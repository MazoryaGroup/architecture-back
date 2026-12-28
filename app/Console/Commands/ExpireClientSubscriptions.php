<?php

namespace App\Console\Commands;

use App\Models\ClientSubscription;
use App\Services\Billing\SubscriptionService;
use Illuminate\Console\Command;
use Throwable;

class ExpireClientSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description =
        'Expire subscriptions and their remaining AI quotas';

    public function handle(
        SubscriptionService $subscriptions
    ): int {

        $expired = 0;
        $failed = 0;

        ClientSubscription::query()

            ->where('status', 'active')

            ->where('expires_at', '<=', now())

            ->select([
                'id',
                'client_id',
            ])

            ->chunkById(100, function ($items) use (
                $subscriptions,
                &$expired,
                &$failed
            ) {

                foreach ($items as $subscription) {

                    try {

                        $expired += $subscriptions
                            ->expireForClient(
                                (int) $subscription->client_id
                            );

                    } catch (Throwable $exception) {

                        $failed++;

                        report($exception);

                        $this->warn(
                            'Failed to expire subscription #' .
                            $subscription->id
                        );
                    }
                }
            });

        $this->info(
            'Expired: ' . $expired
        );

        $this->info(
            'Failed: ' . $failed
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
