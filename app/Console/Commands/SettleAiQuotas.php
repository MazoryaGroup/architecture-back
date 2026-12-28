<?php

namespace App\Console\Commands;

use App\Models\AiCreditTransaction;
use App\Services\Billing\AiCreditService;
use Illuminate\Console\Command;
use Throwable;

class SettleAiQuotas extends Command
{
    protected $signature = 'ai:settle-quotas';

    protected $description =
        'Settle quota reservations for terminal AI design jobs';

    public function handle(
        AiCreditService $credits
    ): int {

        $processed = 0;
        $failed = 0;

        AiCreditTransaction::query()

            ->where('type', 'reserve')

            ->whereHas('job', function ($query) {

                $query->whereIn('status', [

                    'completed',
                    'failed',
                    'cancelled',

                ]);

            })

            // فقط رزروهایی که هنوز تسویه نشده‌اند

            ->whereNotExists(function ($query) {

                $query->selectRaw('1')

                    ->from('ai_credit_transactions as settled')

                    ->whereColumn(
                        'settled.settlement_job_key',
                        'ai_credit_transactions.ai_design_job_id'
                    );

            })

            ->select([
                'id',
                'ai_design_job_id',
            ])

            ->chunkById(100, function ($reservations) use (
                $credits,
                &$processed,
                &$failed
            ) {

                foreach ($reservations as $reservation) {

                    try {

                        $result = $credits->settle(
                            $reservation->ai_design_job_id
                        );

                        if ($result) {
                            $processed++;
                        }

                    } catch (Throwable $exception) {

                        $failed++;

                        report($exception);

                        $this->warn(
                            'Settlement failed for job #' .
                            $reservation->ai_design_job_id
                        );
                    }
                }
            });

        $this->info(
            'Processed: ' . $processed
        );

        $this->info(
            'Failed: ' . $failed
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
