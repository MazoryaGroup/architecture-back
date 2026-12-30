<?php

namespace App\Services\Billing;

use App\Models\Client;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionOrderService
{
    public function __construct(
        private SubscriptionService $subscriptions
    ) {}

    public function createOrder(
        int $clientId,
        int $planId,
        string $requestKey,
        ?int $referralRewardId = null
    ): SubscriptionOrder {

        if (!Str::isUuid($requestKey)) {

            throw ValidationException::withMessages([
                'request_key' => 'Invalid request key.',
            ]);
        }

        $requestKey = strtolower($requestKey);

        return DB::transaction(function () use (
            $clientId,
            $planId,
            $requestKey,
            $referralRewardId
        ) {

            /*
            |--------------------------------------------------------------------------
            | Lock Client
            |--------------------------------------------------------------------------
            */

            $client = Client::query()
                ->whereKey($clientId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $client->is_active,
                403,
                'Account is inactive.'
            );

            /*
            |--------------------------------------------------------------------------
            | Prevent Duplicate Order
            |--------------------------------------------------------------------------
            */

            $existing = SubscriptionOrder::query()
                ->forClient($clientId)
                ->where('request_key', $requestKey)
                ->first();

            if ($existing) {

                if (
                    (int) $existing->subscription_plan_id
                    !== $planId
                    || $existing->referral_reward_id !== $referralRewardId
                ) {

                    throw ValidationException::withMessages([
                        'request_key' => 'Request key is already in use.',
                    ]);
                }

                return $existing;
            }

            /*
            |--------------------------------------------------------------------------
            | Expire Previous Subscription
            |--------------------------------------------------------------------------
            */

            $this->subscriptions->expireForClient($clientId);

            $activeSubscription = $this->subscriptions
                ->activeSubscription($clientId);

            if ($activeSubscription) {

                abort(
                    409,
                    'An active subscription already exists.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Check Previous Open Order
            |--------------------------------------------------------------------------
            */

            $openOrder = SubscriptionOrder::query()
                ->forClient($clientId)
                ->open()
                ->lockForUpdate()
                ->first();

            if ($openOrder) {

                if (
                    $openOrder->status === 'pending'
                    && $openOrder->expires_at->lte(now())
                    && !$openOrder->payment()->exists()
                ) {

                    // Only expire orders that have no payment record.

                    $openOrder->update([
                        'status' => 'expired',
                    ]);

                    app(ReferralDiscountService::class)
                        ->releaseWithoutPayment($openOrder);

                } else {

                    abort(
                        409,
                        'An open subscription order already exists.'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Subscription Plan
            |--------------------------------------------------------------------------
            */

            $plan = SubscriptionPlan::query()
                ->whereKey($planId)
                ->where('is_active', true)
                ->where('type', 'paid')
                ->lockForUpdate()
                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | Create Order Snapshot
            |--------------------------------------------------------------------------
            */

            $discounts = app(ReferralDiscountService::class);

            $reward = $discounts->lockAvailable(
                $clientId,
                $referralRewardId
            );

            $pricing = $discounts->snapshot(
                (int) $plan->price_rial,
                $reward
            );

            $order = SubscriptionOrder::create([

                'public_id' => (string) Str::uuid(),

                'client_id' => $client->id,

                'subscription_plan_id' => $plan->id,

                'request_key' => $requestKey,

                'plan_title_fa' => $plan->title_fa,

                'plan_title_en' => $plan->title_en,

                ...$pricing,

                'duration_days' => $plan->duration_days,

                'analysis_limit' => $plan->analysis_limit,

                'image_limit' => $plan->image_limit,

                'panorama_limit' => $plan->panorama_limit,

                'status' => 'pending',

                'expires_at' => now()->addMinutes(30),

            ]);

            $discounts->reserve($order, $reward);

            return $order;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Find Client Order
    |--------------------------------------------------------------------------
    */

    public function findOrder(
        int $clientId,
        string $publicId
    ): SubscriptionOrder {

        return SubscriptionOrder::query()
            ->forClient($clientId)
            ->where('public_id', $publicId)
            ->with(['payment', 'subscription'])
            ->firstOrFail();
    }
}
