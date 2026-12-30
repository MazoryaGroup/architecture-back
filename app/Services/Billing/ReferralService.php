<?php

namespace App\Services\Billing;

use App\Models\Client;
use App\Models\ClientReferral;
use App\Models\ClientReferralCode;
use App\Models\ReferralSetting;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;
use App\Models\ClientSubscription;
use App\Models\SubscriptionOrder;
use App\Models\ReferralMilestone;
use App\Models\ClientReferralReward;
use Illuminate\Database\Eloquent\Builder;
use App\Services\Notifications\DunaNotificationService;

class ReferralService
{
    /*
    |--------------------------------------------------------------------------
    | Generate Unique Referral Code
    |--------------------------------------------------------------------------
    */

    public function getOrCreateCode(
        int $clientId
    ): ClientReferralCode {

        for ($attempt = 0; $attempt < 5; $attempt++) {

            try {

                return DB::transaction(function () use ($clientId) {

                    $client = Client::query()
                        ->lockForUpdate()
                        ->findOrFail($clientId);

                    if (!$client->is_active) {

                        throw ValidationException::withMessages([
                            'client' => ['Account is inactive.'],
                        ]);
                    }

                    $existing = $client->referralCode()->first();

                    if ($existing) {
                        return $existing;
                    }

                    $code = strtoupper(
                        bin2hex(random_bytes(6))
                    );

                    return $client->referralCode()->create([
                        'code' => $code,
                    ]);

                });

            } catch (UniqueConstraintViolationException $exception) {

                if ($attempt === 4) {
                    throw $exception;
                }

            }
        }

        throw new RuntimeException(
            'Unable to generate referral code.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Register Referral
    |--------------------------------------------------------------------------
    */

    public function recordRegistration(
        Client $newClient,
        ?string $referralCode
    ): ?ClientReferral {

        $code = strtoupper(trim($referralCode ?? ''));

        if ($code === '') {
            return null;
        }

        if (
            !$newClient->wasRecentlyCreated
            || DB::transactionLevel() < 1
        ) {
            throw new LogicException(
                'Referral must be registered during account creation.'
            );
        }

        $settings = ReferralSetting::current();

        if (!$settings->is_active) {

            throw ValidationException::withMessages([
                'referral_code' => [
                    'Referral program is currently unavailable.',
                ],
            ]);
        }

        if (!preg_match('/^[A-F0-9]{12}$/D', $code)) {

            throw ValidationException::withMessages([
                'referral_code' => [
                    'Invalid referral code.',
                ],
            ]);
        }

        $record = ClientReferralCode::query()
            ->where('code', $code)
            ->whereHas('client', function ($query) {

                $query->where('is_active', true);

            })
            ->first();

        if (
            !$record
            || (int) $record->client_id === (int) $newClient->id
        ) {

            throw ValidationException::withMessages([
                'referral_code' => [
                    'Invalid referral code.',
                ],
            ]);
        }

        if ($newClient->receivedReferral()->exists()) {

            throw ValidationException::withMessages([
                'referral_code' => [
                    'A referral has already been registered.',
                ],
            ]);
        }

        return ClientReferral::create([

            'referral_code_id' => $record->id,

            'referrer_client_id' => $record->client_id,

            'referred_client_id' => $newClient->id,

            'status' => 'pending',

        ]);
    }
    public function eligiblePaidOrders(): Builder
    {
        $allowedModes = app()->environment('local', 'testing')
            ? ['sandbox', 'live']
            : ['live'];

        return SubscriptionOrder::query()

            ->where('status', 'paid')

            ->whereNotNull('paid_at')

            ->whereHas('subscription', function ($query) {

                $query
                    ->where('type', 'paid')
                    ->whereColumn(
                        'client_subscriptions.client_id',
                        'subscription_orders.client_id'
                    );

            })

            ->whereHas('payment', function ($query) use ($allowedModes) {

                $query
                    ->where('status', 'verified')
                    ->where('gateway', 'zarinpal')
                    ->where('currency', 'IRR')
                    ->whereIn('gateway_mode', $allowedModes)
                    ->whereIn('verify_code', [100, 101])
                    ->whereNotNull('verified_at')
                    ->whereNotNull('ref_id')
                    ->whereColumn(
                        'subscription_payments.amount_rial',
                        'subscription_orders.price_rial'
                    );

            })

            ->whereHas('invoice');
    }
    public function qualify(
        int $referralId
    ): ClientReferral {

        return DB::transaction(function () use ($referralId) {

            $identity = ClientReferral::findOrFail($referralId);

            Client::query()
                ->lockForUpdate()
                ->findOrFail($identity->referred_client_id);

            $referral = ClientReferral::query()
                ->lockForUpdate()
                ->findOrFail($referralId);

            if ($referral->status !== 'pending') {
                return $referral;
            }

            $order = $this->eligiblePaidOrders()

                ->where('client_id', $referral->referred_client_id)

                ->orderBy('paid_at')

                ->orderBy('id')

                ->first();

            if (!$order) {
                return $referral;
            }

            $referral->update([

                'qualifying_order_id' => $order->id,

                'qualified_at' => now(),

                'status' => 'qualified',

                'analysis_reward' => 0,

                'image_reward' => 0,

                'panorama_reward' => 0,

            ]);

            return $referral;

        }, 3);
    }
    public function awardMilestones(
        int $clientId
    ): int {

        return DB::transaction(function () use ($clientId) {

            $client = Client::query()
                ->lockForUpdate()
                ->findOrFail($clientId);

            if (
                !$client->is_active
                || !ReferralSetting::current()->is_active
            ) {
                return 0;
            }

            $successful = $client->sentReferrals()

                ->whereIn('status', [
                    'qualified',
                    'rewarded',
                ])

                ->count();

            $milestones = ReferralMilestone::query()

                ->where('is_active', true)

                ->where('required_referrals', '<=', $successful)

                ->orderBy('required_referrals')

                ->get();

            $created = 0;

            foreach ($milestones as $milestone) {

                $exists = $client->referralRewards()

                    ->where(function ($query) use ($milestone) {

                        $query->where(
                            'referral_milestone_id',
                            $milestone->id
                        )->orWhere(
                            'required_referrals',
                            $milestone->required_referrals
                        );

                    })

                    ->exists();

                if ($exists) {
                    continue;
                }

                $hasQuota = (
                        $milestone->analysis_reward
                        + $milestone->image_reward
                        + $milestone->panorama_reward
                    ) > 0;

                $reward = $client->referralRewards()->create([

                    'referral_milestone_id' => $milestone->id,

                    'required_referrals' =>
                        $milestone->required_referrals,

                    'qualified_referral_count' => $successful,

                    'analysis_reward' => $milestone->analysis_reward,

                    'image_reward' => $milestone->image_reward,

                    'panorama_reward' => $milestone->panorama_reward,

                    'discount_percent' => $milestone->discount_percent,

                    'quota_status' => $hasQuota
                        ? 'pending'
                        : 'none',

                    'discount_status' => $milestone->discount_percent > 0
                        ? 'available'
                        : 'none',

                ]);
                app(DunaNotificationService::class)->queue(
                    clientId: $client->id,
                    eventCode: 'referral_rewarded',
                    reference: 'reward:' . $reward->id,
                    context: [
                        'reward_id' => $reward->id,
                        'milestone_id' => $milestone->id,
                    ]
                );

                $created++;


            }

            return $created;

        }, 3);
    }

    public function grantQuotaReward(
        int $rewardId
    ): ClientReferralReward {

        return DB::transaction(function () use ($rewardId) {

            $identity = ClientReferralReward::findOrFail($rewardId);

            $client = Client::query()
                ->lockForUpdate()
                ->findOrFail($identity->client_id);

            $reward = ClientReferralReward::query()
                ->lockForUpdate()
                ->findOrFail($rewardId);

            if (
                $reward->quota_status !== 'pending'
                || !$client->is_active
            ) {
                return $reward;
            }

            $subscription = ClientSubscription::query()

                ->where('client_id', $client->id)

                ->where('status', 'active')

                ->where('starts_at', '<=', now())

                ->where('expires_at', '>', now())

                ->lockForUpdate()

                ->first();

            if (!$subscription) {
                return $reward;
            }

            $rewards = [
                'analysis' => $reward->analysis_reward,
                'image' => $reward->image_reward,
                'panorama' => $reward->panorama_reward,
            ];

            foreach ($rewards as $operation => $amount) {

                $amount = (int) $amount;

                if ($amount <= 0) {
                    continue;
                }

                $limitField = $operation . '_limit';

                $remainingField = $operation . '_remaining';

                $newLimit =
                    (int) $subscription->{$limitField} + $amount;

                $newRemaining =
                    (int) $subscription->{$remainingField} + $amount;

                if (
                    $newLimit > 4294967295
                    || $newRemaining > $newLimit
                ) {
                    throw new RuntimeException(
                        'Referral reward exceeds quota bounds.'
                    );
                }

                $subscription->{$limitField} = $newLimit;

                $subscription->{$remainingField} = $newRemaining;

                $subscription->creditTransactions()->create([

                    'ai_design_job_id' => null,

                    'type' => 'grant',

                    'operation' => $operation,

                    'credits_delta' => $amount,

                    'balance_after' => $newRemaining,

                    'event_key' => sprintf(
                        'referral-reward:%d:grant:%s',
                        $reward->id,
                        $operation
                    ),

                    'reason' => 'referral_milestone_reward',

                ]);
            }

            $subscription->save();

            $reward->update([

                'quota_status' => 'granted',

                'reward_subscription_id' => $subscription->id,

                'quota_granted_at' => now(),

            ]);

            return $reward;

        }, 3);
    }
    public function settleClient(int $clientId): array
    {
        $created = $this->awardMilestones($clientId);

        $pending = ClientReferralReward::query()

            ->where('client_id', $clientId)

            ->where('quota_status', 'pending')

            ->orderBy('id')

            ->pluck('id');

        $granted = 0;

        $waiting = 0;

        foreach ($pending as $id) {

            $reward = $this->grantQuotaReward((int) $id);

            if ($reward->quota_status === 'granted') {
                $granted++;
            } else {
                $waiting++;
            }
        }

        return [
            'created' => $created,
            'granted' => $granted,
            'waiting' => $waiting,
        ];
    }
}
