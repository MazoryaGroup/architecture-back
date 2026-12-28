<?php

namespace App\Console\Commands;

use App\Models\SubscriptionPayment;
use App\Services\Billing\Providers\ZarinpalProvider;
use App\Services\Billing\SubscriptionPaymentService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ReconcileSubscriptionPayments extends Command
{
    protected $signature = 'payments:reconcile
        {--limit=10 : Maximum payments per execution}
        {--execute : Perform payment reconciliation}';

    protected $description =
        'Reconcile unresolved subscription payments';

    private const MAX_ATTEMPTS = 12;

    private const TERMINAL_STATUSES = [
        'fulfilled',
        'manual_review',
        'skipped',
    ];

    public function handle(
        SubscriptionPaymentService $service,
        ZarinpalProvider $provider
    ): int {

        $limit = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT
        );

        if ($limit === false || $limit < 1 || $limit > 20) {

            $this->error('Limit must be between 1 and 20.');

            return self::FAILURE;
        }

        try {

            $mode = $provider->gatewayMode();

        } catch (Throwable $exception) {

            $this->error('Payment gateway is not configured.');

            return self::FAILURE;
        }

        $ids = $this->eligible($mode)

            ->orderBy('recovery_next_at')

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        $this->info('Gateway: ' . $mode);

        $this->info('Candidates: ' . $ids->count());

        /*
        |--------------------------------------------------------------------------
        | Dry Run
        |--------------------------------------------------------------------------
        */

        if (!$this->option('execute')) {

            $this->info(
                'Dry run. No gateway requests were sent.'
            );

            return self::SUCCESS;
        }

        $processed = 0;
        $fulfilled = 0;
        $manual = 0;
        $failed = 0;

        foreach ($ids as $paymentId) {

            try {

                $claim = $this->claim(
                    (int) $paymentId,
                    $mode
                );

                if (!$claim) {
                    continue;
                }

                if (!$claim['run']) {

                    $manual++;

                    continue;
                }

                try {

                    $result = $service->recoverPayment(
                        (int) $paymentId
                    );

                } catch (Throwable $exception) {

                    $result = [
                        'recovery_status' => 'inquiry_unavailable',
                        'gateway_status' => null,
                    ];

                    $failed++;
                }

                $status = $this->finish(
                    (int) $paymentId,
                    $claim,
                    $result
                );

                $processed++;

                if ($status === 'fulfilled') {
                    $fulfilled++;
                }

                if ($status === 'manual_review') {
                    $manual++;
                }

            } catch (Throwable $exception) {

                $failed++;

                $this->warn(
                    'Payment #' . $paymentId
                    . ' requires another review.'
                );
            }
        }

        $this->table(
            ['Result', 'Count'],
            [
                ['Processed', $processed],
                ['Fulfilled', $fulfilled],
                ['Manual review', $manual],
                ['Failed', $failed],
            ]
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }

    /*
    |--------------------------------------------------------------------------
    | Eligible Payments
    |--------------------------------------------------------------------------
    */

    private function eligible(string $mode): Builder
    {
        return SubscriptionPayment::query()

            ->where('gateway', 'zarinpal')

            ->where('gateway_mode', $mode)

            ->whereIn('status', [
                'created',
                'requesting',
                'pending',
                'verification_pending',
                'verified',
                'review',
            ])

            ->whereHas('order', function (Builder $query) {

                $query->whereIn('status', [
                    'pending',
                    'payment_review',
                ]);
            })

            ->where(
                'created_at',
                '<=',
                now()->subMinutes(2)
            )

            ->where(function (Builder $query) {

                $query->whereNotIn('status', [
                    'created',
                    'requesting',
                ])

                    ->orWhere(
                        'updated_at',
                        '<=',
                        now()->subMinutes(2)
                    );
            })

            ->where(function (Builder $query) {

                $query->where(
                    'status',
                    '!=',
                    'verification_pending'
                )

                    ->orWhere(
                        'updated_at',
                        '<=',
                        now()->subSeconds(90)
                    );
            })

            ->where(function (Builder $query) {

                $query->whereNull('recovery_status')

                    ->orWhereNotIn(
                        'recovery_status',
                        self::TERMINAL_STATUSES
                    );
            })

            ->where(function (Builder $query) {

                $query->whereNull('recovery_next_at')

                    ->orWhere(
                        'recovery_next_at',
                        '<=',
                        now()
                    );
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Claim Payment
    |--------------------------------------------------------------------------
    */

    private function claim(
        int $paymentId,
        string $mode
    ): ?array {

        return DB::transaction(function () use (
            $paymentId,
            $mode
        ) {

            $payment = $this->eligible($mode)

                ->whereKey($paymentId)

                ->lockForUpdate()

                ->first();

            if (!$payment) {
                return null;
            }

            $attempt = $payment->recovery_attempts + 1;

            $manual = $payment->recovery_status === 'manual_retry';

            $interruptedManual =
                $payment->recovery_status === 'manual_retry_processing';

            if (
                $interruptedManual

                || $attempt > 65535

                || (
                    !$manual
                    && $attempt > self::MAX_ATTEMPTS
                )
            ) {

                DB::table('subscription_payments')

                    ->where('id', $paymentId)

                    ->update([
                        'recovery_status' => 'manual_review',
                        'recovery_next_at' => null,
                        'recovery_token' => null,
                    ]);

                return [
                    'attempt' => $attempt,
                    'token' => null,
                    'manual' => false,
                    'run' => false,
                ];
            }

            $token = (string) Str::uuid();

            DB::table('subscription_payments')

                ->where('id', $paymentId)

                ->update([

                    'recovery_attempts' => $attempt,

                    'recovery_last_at' => now(),

                    'recovery_next_at' =>
                        now()->addMinutes(5),

                    'recovery_token' => $token,

                    'recovery_status' => $manual
                        ? 'manual_retry_processing'
                        : $payment->recovery_status,
                ]);

            return [
                'attempt' => $attempt,
                'token' => $token,
                'manual' => $manual,
                'run' => true,
            ];

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Save Recovery Result
    |--------------------------------------------------------------------------
    */

    private function finish(
        int $paymentId,
        array $claim,
        array $result
    ): ?string {

        $status = $result['recovery_status']
            ?? 'inquiry_unavailable';

        if (!in_array($status, [
            'fulfilled',
            'manual_review',
            'skipped',
            'waiting',
            'busy',
            'verification_review',
            'verified_unfulfilled',
            'inquiry_unavailable',
        ], true)) {

            $status = 'inquiry_unavailable';
        }

        if (
            (
                $claim['manual']
                || $claim['attempt'] >= self::MAX_ATTEMPTS
            )

            && !in_array(
                $status,
                self::TERMINAL_STATUSES,
                true
            )
        ) {

            $status = 'manual_review';
        }

        $next = null;

        if (!in_array(
            $status,
            self::TERMINAL_STATUSES,
            true
        )) {

            $delay = match (true) {

                $claim['attempt'] <= 2 => 5,

                $claim['attempt'] <= 4 => 10,

                $claim['attempt'] <= 6 => 15,

                $claim['attempt'] <= 8 => 30,

                default => 60,
            };

            $next = now()->addMinutes($delay);
        }

        $updates = [

            'recovery_status' => $status,

            'recovery_next_at' => $next,

            'recovery_token' => null,
        ];

        $gatewayStatus = $result['gateway_status'] ?? null;

        if (in_array($gatewayStatus, [
            'PAID',
            'VERIFIED',
            'IN_BANK',
            'FAILED',
            'REVERSED',
        ], true)) {

            $updates['recovery_gateway_status'] =
                $gatewayStatus;
        }

        $updated = DB::table('subscription_payments')

            ->where('id', $paymentId)

            ->where(
                'recovery_token',
                $claim['token']
            )

            ->update($updates);

        return $updated === 1
            ? $status
            : null;
    }
}
