<?php

namespace App\Console\Commands;

use App\Models\ClientReferralReward;
use App\Services\Billing\ReferralDiscountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReleaseReferralDiscounts extends Command
{
    protected $signature =
        'referrals:release-discounts {--limit=100}';

    protected $description =
        'Release abandoned and definitively rejected referral discounts';

    public function handle(
        ReferralDiscountService $discounts
    ): int {

        $limit = max(
            1,
            min(1000, (int) $this->option('limit'))
        );

        $ids = ClientReferralReward::query()

            ->where('discount_status', 'reserved')

            ->whereHas('discountOrder', function ($order) {

                $order->whereNull('paid_at')

                    ->where(function ($query) {

                        $query->where(function ($pending) {

                            $pending->where('status', 'pending')
                                ->where('expires_at', '<=', now())
                                ->doesntHave('payment');

                        })

                        ->orWhere(function ($closed) {

                            $closed->whereIn('status', [
                                'cancelled',
                                'expired',
                            ])

                            ->where(function ($query) {

                                $query->doesntHave('payment')

                                    ->orWhereHas(
                                        'payment',
                                        function ($payment) {

                                            $payment
                                                ->where('status', 'failed')
                                                ->where(
                                                    'error_code',
                                                    'zarinpal_request_rejected'
                                                )
                                                ->whereNull('authority')
                                                ->whereNull('ref_id')
                                                ->whereNull('verified_at');

                                        }
                                    );

                            });

                        });

                    });

            })

            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $released = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($ids as $id) {

            try {

                if ($discounts->releaseAbandoned((int) $id)) {
                    $released++;
                } else {
                    $skipped++;
                }

            } catch (Throwable $exception) {

                $failed++;

                Log::warning(
                    'Referral discount release failed.',
                    [
                        'reward_id' => $id,
                        'exception_type' => get_class($exception),
                    ]
                );
            }
        }

        $this->table(
            ['Result', 'Count'],
            [
                ['Candidates', $ids->count()],
                ['Released', $released],
                ['Skipped', $skipped],
                ['Failed', $failed],
            ]
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
