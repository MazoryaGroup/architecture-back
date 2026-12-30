<?php

namespace App\Services\Billing;

use App\Models\AiCreditTransaction;
use App\Models\AiDesignJob;
use App\Models\Client;
use App\Models\ClientSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AiCreditService
{
    /*
    |--------------------------------------------------------------------------
    | Reserve Quota
    |--------------------------------------------------------------------------
    */

    public function reserve(
        int $clientId,
        int $jobId
    ): AiCreditTransaction {

        return DB::transaction(function () use (
            $clientId,
            $jobId
        ) {

            $client = Client::query()
                ->lockForUpdate()
                ->findOrFail($clientId);

            abort_unless(
                $client->is_active,
                403,
                'Account is inactive.'
            );

            $job = $this->lockJob(
                $clientId,
                $jobId
            );

            $operation = $this->resolveOperation(
                $job
            );

            $eventKey =
                'job:' . $job->id . ':reserve';

            // جلوگیری از مصرف تکراری سهمیه

            $existing = AiCreditTransaction::query()
                ->where('event_key', $eventKey)
                ->first();

            if ($existing) {

                if (
                    $existing->type !== 'reserve'
                    || $existing->operation !== $operation
                    || (int) $existing->ai_design_job_id
                    !== $job->id
                ) {

                    throw new RuntimeException(
                        'Invalid existing quota reservation.'
                    );
                }

                return $existing;
            }

            abort_unless(
                $job->status === 'queued',
                409,
                'Invalid AI job status.'
            );

            $subscription = ClientSubscription::query()
                ->forClient($clientId)
                ->active()
                ->lockForUpdate()
                ->first();

            if (!$subscription) {

                abort(
                    402,
                    'An active subscription is required.'
                );
            }

            if (
                app(SubscriptionReplacementService::class)
                    ->protectsBalance($subscription)
            ) {

                abort(
                    409,
                    'Subscription change is finalizing. Please try again shortly.'
                );
            }

            if (!$subscription->hasQuota($operation)) {

                abort(
                    402,
                    'AI quota exhausted for ' . $operation . '.'
                );
            }

            $balance =
                $subscription->remainingFor($operation) - 1;

            $subscription->update([

                $operation . '_remaining' => $balance,

            ]);

            return AiCreditTransaction::create([

                'client_subscription_id' =>
                    $subscription->id,

                'ai_design_job_id' => $job->id,

                'type' => 'reserve',

                'operation' => $operation,

                'credits_delta' => -1,

                'balance_after' => $balance,

                'event_key' => $eventKey,

                'reason' => 'AI quota reservation',

            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Settle AI Job
    |--------------------------------------------------------------------------
    */

    public function settle(
        int $jobId
    ): ?AiCreditTransaction {

        $originalJob = AiDesignJob::query()
            ->with('clientProject:id,client_id')
            ->findOrFail($jobId);

        $clientId = (int) (
        $originalJob->clientProject?->client_id
        );

        if ($clientId < 1) {

            throw new RuntimeException(
                'AI job client could not be resolved.'
            );
        }

        return DB::transaction(function () use (
            $clientId,
            $jobId
        ) {

            Client::query()
                ->lockForUpdate()
                ->findOrFail($clientId);

            $job = $this->lockJob(
                $clientId,
                $jobId
            );

            if (!in_array($job->status, [

                'completed',
                'failed',
                'cancelled',

            ], true)) {

                return null;
            }

            $eventKey =
                'job:' . $job->id . ':settle';

            // جلوگیری از تسویه دوباره

            $existing = AiCreditTransaction::query()
                ->where('event_key', $eventKey)
                ->first();

            if ($existing) {
                return $existing;
            }

            $reservation = AiCreditTransaction::query()
                ->where(
                    'event_key',
                    'job:' . $job->id . ':reserve'
                )
                ->where('type', 'reserve')
                ->first();

            // Jobهای قدیمی فاز 4

            if (!$reservation) {
                return null;
            }

            $operation = $this->resolveOperation(
                $job
            );

            if (
                $reservation->operation !== $operation
                || $reservation->credits_delta !== -1
                || (int) $reservation->ai_design_job_id
                !== $job->id
            ) {

                throw new RuntimeException(
                    'Invalid quota reservation.'
                );
            }

            $subscription = ClientSubscription::query()
                ->forClient($clientId)
                ->whereKey(
                    $reservation->client_subscription_id
                )
                ->lockForUpdate()
                ->firstOrFail();

            $balance =
                $subscription->remainingFor($operation);

            $delta = 0;

            /*
            |--------------------------------------------------------------------------
            | Successful Generation
            |--------------------------------------------------------------------------
            */

            if ($job->status === 'completed') {

                $type = 'capture';

                $reason = 'AI generation completed';

                /*
                |--------------------------------------------------------------------------
                | Failed or Cancelled Generation
                |--------------------------------------------------------------------------
                */

            } elseif (
                $subscription->isActive()
                || app(SubscriptionReplacementService::class)
                    ->protectsBalance($subscription)
            ) {

                $type = 'refund';

                $delta = 1;

                $balance++;

                if (
                    $balance >
                    $subscription->limitFor($operation)
                ) {

                    throw new RuntimeException(
                        'Invalid quota refund balance.'
                    );
                }

                $subscription->update([

                    $operation . '_remaining' => $balance,

                ]);

                $reason =
                    'AI generation failed or cancelled';

                /*
                |--------------------------------------------------------------------------
                | Expired Subscription
                |--------------------------------------------------------------------------
                */

            } else {

                $type = 'refund_expired';

                $reason =
                    'Subscription is no longer active';
            }

            return AiCreditTransaction::create([

                'client_subscription_id' =>
                    $subscription->id,

                'ai_design_job_id' => $job->id,

                'type' => $type,

                'operation' => $operation,

                'credits_delta' => $delta,

                'balance_after' => $balance,

                'event_key' => $eventKey,

                'reason' => $reason,

            ]);
        });
    }

    /*
|--------------------------------------------------------------------------
| Verify Reservation Before Provider Request
|--------------------------------------------------------------------------
*/

    public function hasValidReservation(
        AiDesignJob $job
    ): bool {

        if ($job->status !== 'processing') {
            return false;
        }

        $operation = $this->resolveOperation($job);

        $clientId = (int) $job->clientProject()
            ->value('client_id');

        if ($clientId < 1) {
            return false;
        }

        $reserved = AiCreditTransaction::query()

            ->where(
                'event_key',
                'job:' . $job->id . ':reserve'
            )

            ->where('type', 'reserve')

            ->where('operation', $operation)

            ->where('ai_design_job_id', $job->id)

            ->where('credits_delta', -1)

            ->whereHas('subscription', function ($query) use (
                $clientId
            ) {

                $query->where('client_id', $clientId);

            })

            ->exists();

        if (!$reserved) {
            return false;
        }

        return !AiCreditTransaction::query()
            ->where('settlement_job_key', $job->id)
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Safe Automatic Settlement
    |--------------------------------------------------------------------------
    */

    public function settleSafely(
        int $jobId
    ): void {

        if ($jobId < 1) {
            return;
        }

        try {

            $terminal = AiDesignJob::query()
                ->whereKey($jobId)
                ->whereIn('status', [
                    'completed',
                    'failed',
                    'cancelled',
                ])
                ->exists();

            if ($terminal) {

                $this->settle($jobId);
            }

        } catch (\Throwable $exception) {

            // Scheduler will retry unsettled reservations.

            report($exception);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Lock Owned AI Job
    |--------------------------------------------------------------------------
    */

    private function lockJob(
        int $clientId,
        int $jobId
    ): AiDesignJob {

        return AiDesignJob::query()
            ->whereKey($jobId)
            ->whereHas(
                'clientProject',
                fn ($query) =>
                $query->where(
                    'client_id',
                    $clientId
                )
            )
            ->lockForUpdate()
            ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Quota Operation
    |--------------------------------------------------------------------------
    */

    private function resolveOperation(
        AiDesignJob $job
    ): string {

        if (!array_key_exists(

            $job->type,

            SubscriptionPlan::OPERATIONS

        )) {

            throw new RuntimeException(
                'Invalid AI operation.'
            );
        }

        return $job->type;
    }
}
