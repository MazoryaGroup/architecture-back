<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\ClientSubscription;
use App\Models\ClientNotificationRule;
use App\Services\Notifications\DunaNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class QueueSubscriptionExpiryNotifications extends Command
{
    protected $signature = 'duna:notifications:subscription-reminders
        {--execute : Queue subscription reminders}
        {--id= : Process a specific subscription}';

    protected $description =
        'Queue notifications for subscriptions nearing expiration';

    public function handle(
        DunaNotificationService $notifications
    ): int {

        $days = (int) config(
            'duna_notifications.subscription_reminder_days',
            3
        );

        if ($days < 1 || $days > 30) {

            $this->error('Invalid reminder interval.');

            return self::FAILURE;
        }

        $now = now();

        $query = ClientSubscription::query()
            ->where('status', 'active')
            ->where('starts_at', '<=', $now)
            ->where('expires_at', '>', $now)
            ->where(
                'expires_at',
                '<=',
                $now->copy()->addDays($days)
            )
            ->whereHas(
                'client',
                fn ($query) =>
                $query->where('is_active', true)
            );

        if ($this->option('id') !== null) {

            $id = filter_var(
                $this->option('id'),
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($id === false) {
                $this->error('Invalid subscription ID.');

                return self::FAILURE;
            }

            $query->whereKey($id);
        }

        if (!$this->option('execute')) {

            $this->info(
                'Eligible subscriptions: ' . $query->count()
            );

            $this->warn('Dry run. No reminders queued.');

            return self::SUCCESS;
        }

        $rule = ClientNotificationRule::query()
            ->where('event_code', 'subscription_expiring')
            ->first();

        if (!$rule || (
                !$rule->email_enabled && !$rule->sms_enabled
            )) {

            $this->info('Subscription reminders are disabled.');

            return self::SUCCESS;
        }

        $created = 0;
        $existing = 0;
        $failures = 0;

        $query->select(['id', 'client_id'])

            ->chunkById(100, function ($subscriptions) use (
                $notifications,
                $days,
                &$created,
                &$existing,
                &$failures
            ) {

                foreach ($subscriptions as $candidate) {

                    try {

                        $deliveries = DB::transaction(
                            function () use (
                                $candidate,
                                $notifications,
                                $days
                            ) {

                                $client = Client::query()
                                    ->lockForUpdate()
                                    ->find($candidate->client_id);

                                if (!$client || !$client->is_active) {
                                    return collect();
                                }

                                $now = now();

                                $subscription =
                                    ClientSubscription::query()
                                        ->forClient($client->id)
                                        ->where('status', 'active')
                                        ->where('starts_at', '<=', $now)
                                        ->where('expires_at', '>', $now)
                                        ->where(
                                            'expires_at',
                                            '<=',
                                            $now->copy()->addDays($days)
                                        )
                                        ->lockForUpdate()
                                        ->find($candidate->id);

                                if (!$subscription) {
                                    return collect();
                                }

                                $expiryTimestamp =
                                    $subscription->expires_at
                                        ->getTimestamp();

                                return $notifications->queue(
                                    clientId: $client->id,
                                    eventCode: 'subscription_expiring',
                                    reference:
                                    'subscription:'
                                    . $subscription->id
                                    . ':'
                                    . $expiryTimestamp,
                                    context: [
                                        'subscription_id' =>
                                            $subscription->id,
                                        'expires_at_timestamp' =>
                                            $expiryTimestamp,
                                    ]
                                );
                            }
                        );

                        foreach ($deliveries as $delivery) {

                            if ($delivery->wasRecentlyCreated) {
                                $created++;
                            } else {
                                $existing++;
                            }
                        }

                    } catch (Throwable $exception) {

                        $failures++;

                        $this->error(
                            'Reminder error: ' . $candidate->id
                        );
                    }
                }
            });

        $this->info('Created: ' . $created);
        $this->info('Already exists: ' . $existing);
        $this->info('Failures: ' . $failures);

        return $failures > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
