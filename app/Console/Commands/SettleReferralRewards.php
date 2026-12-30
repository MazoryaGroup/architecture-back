<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\ClientReferral;
use App\Models\ReferralSetting;
use App\Services\Billing\ReferralService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class SettleReferralRewards extends Command
{
    protected $signature = 'referrals:settle {--limit=100}';

    protected $description = 'Process referral milestones and rewards';

    public function handle(ReferralService $service): int
    {
        $limit = max(
            1,
            min(1000, (int) $this->option('limit'))
        );

        $qualified = 0;
        $created = 0;
        $granted = 0;
        $waiting = 0;
        $failed = 0;

        /*
        |--------------------------------------------------------------------------
        | Confirm Successful Referrals
        |--------------------------------------------------------------------------
        */

        $paidClients = $service->eligiblePaidOrders()
            ->select('client_id');

        $referralIds = ClientReferral::query()

            ->where('status', 'pending')

            ->whereIn('referred_client_id', $paidClients)

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        foreach ($referralIds as $id) {

            try {

                $referral = $service->qualify((int) $id);

                if ($referral->status === 'qualified') {
                    $qualified++;
                }

            } catch (Throwable $exception) {

                $failed++;

                Log::warning('Referral qualification failed.', [
                    'referral_id' => $id,
                    'exception_class' => get_class($exception),
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Find Clients Eligible For Rewards
        |--------------------------------------------------------------------------
        */

        $enabled = ReferralSetting::current()->is_active;

        $clientIds = Client::query()

            ->where('is_active', true)

            ->where(function ($query) use ($enabled) {

                $query->where(function ($pending) {

                    $pending->whereHas(
                        'referralRewards',
                        fn ($reward) =>
                        $reward->where('quota_status', 'pending')
                    )->whereHas('subscriptions', function ($subscription) {

                        $subscription
                            ->where('status', 'active')
                            ->where('starts_at', '<=', now())
                            ->where('expires_at', '>', now());

                    });

                });

                if ($enabled) {

                    $query->orWhereExists(function ($milestone) {

                        $milestone

                            ->selectRaw('1')

                            ->from('referral_milestones as rm')

                            ->where('rm.is_active', true)

                            ->whereRaw("
                                rm.required_referrals <= (
                                    SELECT COUNT(*)
                                    FROM client_referrals AS cr
                                    WHERE cr.referrer_client_id = clients.id
                                    AND cr.status IN ('qualified', 'rewarded')
                                )
                            ")

                            ->whereNotExists(function ($reward) {

                                $reward

                                    ->selectRaw('1')

                                    ->from('client_referral_rewards as crr')

                                    ->whereColumn(
                                        'crr.client_id',
                                        'clients.id'
                                    )

                                    ->where(function ($match) {

                                        $match->whereColumn(
                                            'crr.referral_milestone_id',
                                            'rm.id'
                                        )->orWhereColumn(
                                            'crr.required_referrals',
                                            'rm.required_referrals'
                                        );

                                    });

                            });

                    });
                }
            })

            ->orderBy('id')

            ->limit($limit)

            ->pluck('id');

        /*
        |--------------------------------------------------------------------------
        | Settle Milestone Rewards
        |--------------------------------------------------------------------------
        */

        foreach ($clientIds as $clientId) {

            try {

                $result = $service->settleClient((int) $clientId);

                $created += $result['created'];

                $granted += $result['granted'];

                $waiting += $result['waiting'];

            } catch (Throwable $exception) {

                $failed++;

                Log::warning('Milestone settlement failed.', [
                    'client_id' => $clientId,
                    'exception_class' => get_class($exception),
                ]);
            }
        }

        $this->table(
            ['Result', 'Count'],
            [
                ['Qualified referrals', $qualified],
                ['New milestone rewards', $created],
                ['Granted quotas', $granted],
                ['Waiting for subscription', $waiting],
                ['Failed', $failed],
            ]
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
