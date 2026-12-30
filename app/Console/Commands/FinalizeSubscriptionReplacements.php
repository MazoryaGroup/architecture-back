<?php

namespace App\Console\Commands;

use App\Models\SubscriptionOrder;
use App\Services\Billing\SubscriptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class FinalizeSubscriptionReplacements extends Command
{
    protected $signature =
        'subscriptions:finalize-replacements {--limit=100}';

    protected $description =
        'Finalize verified subscription replacements after AI settlement';

    public function handle(
        SubscriptionService $subscriptions
    ): int {

        $limit = max(
            1,
            min(500, (int) $this->option('limit'))
        );

        $modes = app()->environment(
            'local',
            'testing',
            'staging'
        ) ? ['sandbox', 'live'] : ['live'];

        $ids = SubscriptionOrder::query()

            ->where('status', 'payment_review')

            ->whereNotNull('paid_at')

            ->whereNotNull('replaces_subscription_id')

            ->whereHas('client', function ($query) {
                $query->where('is_active', true);
            })

            ->whereHas('payment', function ($query) use ($modes) {

                $query
                    ->where('status', 'verified')
                    ->where('gateway', 'zarinpal')
                    ->where('currency', 'IRR')
                    ->whereIn('gateway_mode', $modes)
                    ->whereIn('verify_code', [100, 101])
                    ->whereNotNull('verified_at')
                    ->whereNotNull('authority')
                    ->whereNotNull('ref_id')
                    ->whereColumn(
                        'subscription_payments.amount_rial',
                        'subscription_orders.price_rial'
                    );
            })

            ->whereExists(function ($query) {

                $query->selectRaw('1')

                    ->from('client_subscriptions as previous')

                    ->whereColumn(
                        'previous.id',
                        'subscription_orders.replaces_subscription_id'
                    )

                    ->whereColumn(
                        'previous.client_id',
                        'subscription_orders.client_id'
                    )

                    ->where('previous.status', 'active');

            })

            ->whereNotExists(function ($query) {

                $query->selectRaw('1')

                    ->from('ai_credit_transactions as reservation')

                    ->whereColumn(
                        'reservation.client_subscription_id',
                        'subscription_orders.replaces_subscription_id'
                    )

                    ->where('reservation.type', 'reserve')

                    ->whereNotExists(function ($settlement) {

                        $settlement->selectRaw('1')

                            ->from('ai_credit_transactions as settlement')

                            ->whereColumn(
                                'settlement.settlement_job_key',
                                'reservation.ai_design_job_id'
                            );

                    });

            })

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        $activated = 0;
        $waiting = 0;
        $failed = 0;

        foreach ($ids as $id) {

            try {

                $subscription = $subscriptions->activatePaidOrder(
                    (int) $id
                );

                if ($subscription) {
                    $activated++;
                } else {
                    $waiting++;
                }

            } catch (Throwable $exception) {

                $failed++;

                Log::warning(
                    'Subscription replacement finalization failed.',
                    [
                        'order_id' => (int) $id,
                        'exception_type' => get_class($exception),
                    ]
                );

            }
        }

        $this->table(
            ['Result', 'Count'],
            [
                ['Candidates', $ids->count()],
                ['Activated', $activated],
                ['Waiting', $waiting],
                ['Failed', $failed],
            ]
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
