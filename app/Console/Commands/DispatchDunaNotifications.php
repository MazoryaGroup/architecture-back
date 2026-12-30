<?php

namespace App\Console\Commands;

use App\Models\ClientNotificationDelivery;
use App\Services\Notifications\DunaNotificationDispatcher;
use Illuminate\Console\Command;
use Throwable;

class DispatchDunaNotifications extends Command
{
    protected $signature = 'duna:notifications:dispatch
        {--execute : Process pending notifications}
        {--limit=20 : Maximum deliveries}
        {--id= : Process a specific delivery}';

    protected $description =
        'Process pending Duna notification deliveries';

    public function handle(
        DunaNotificationDispatcher $dispatcher
    ): int {

        $limit = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 100,
                ],
            ]
        );

        if ($limit === false) {
            $this->error('Invalid limit.');

            return self::FAILURE;
        }

        $rawId = $this->option('id');
        $id = null;

        if ($rawId !== null) {

            $id = filter_var(
                $rawId,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($id === false) {
                $this->error('Invalid delivery ID.');

                return self::FAILURE;
            }
        }

        $query = ClientNotificationDelivery::query()
            ->where('status', 'pending')
            ->where(function ($query) {
                $query
                    ->whereNull('available_at')
                    ->orWhere('available_at', '<=', now());
            });

        if ($id !== null) {
            $query->whereKey($id);
        }

        $ids = $query
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $this->info(
            'Pending deliveries selected: ' . $ids->count()
        );

        if (!$this->option('execute')) {

            $this->warn(
                'Dry run. No notifications were processed.'
            );

            return self::SUCCESS;
        }

        if ($id === null) {

            $stale = $dispatcher->markStaleClaims();

            $this->info(
                'Stale deliveries marked uncertain: ' . $stale
            );
        }

        $results = [
            'accepted' => 0,
            'simulated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'uncertain' => 0,
            'not_claimed' => 0,
            'exception' => 0,
        ];

        foreach ($ids as $deliveryId) {

            try {

                $status = $dispatcher->dispatch(
                    (int) $deliveryId
                );

                $status = $status ?? 'not_claimed';

                $results[$status] =
                    ($results[$status] ?? 0) + 1;

            } catch (Throwable $exception) {

                $results['exception']++;

                $this->error(
                    "Processing error for delivery {$deliveryId}"
                );
            }
        }

        $this->newLine();

        foreach ($results as $status => $count) {

            $this->line(
                ucfirst($status) . ': ' . $count
            );
        }

        return $results['exception'] > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
