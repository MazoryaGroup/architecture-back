<?php

namespace App\Services\Billing;

use App\Models\AiCreditTransaction;
use App\Models\Client;
use App\Models\ClientSubscription;
use App\Models\SubscriptionPlan;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use App\Models\SubscriptionOrder;
use RuntimeException;
use App\Services\Notifications\DunaNotificationService;

class SubscriptionService
{
    /*
    |--------------------------------------------------------------------------
    | Active Subscription
    |--------------------------------------------------------------------------
    */

    public function activeSubscription(
        int $clientId
    ): ?ClientSubscription {

        return ClientSubscription::query()
            ->forClient($clientId)
            ->active()
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Free Trial
    |--------------------------------------------------------------------------
    */

    public function grantTrial(
        int $clientId
    ): ?ClientSubscription {

        return DB::transaction(function () use ($clientId) {

            $client = Client::query()
                ->lockForUpdate()
                ->findOrFail($clientId);

            if (!$client->is_active) {
                return null;
            }

            $now = now();

            $this->expireDueLocked(
                $clientId,
                $now
            );

            // جلوگیری از دریافت مجدد هدیه

            $existingTrial = ClientSubscription::query()
                ->forClient($clientId)
                ->trial()
                ->first();

            if ($existingTrial) {
                return $existingTrial;
            }

            $hasActiveSubscription =
                ClientSubscription::query()
                    ->forClient($clientId)
                    ->where('status', 'active')
                    ->exists();

            if ($hasActiveSubscription) {
                return null;
            }

            $plan = SubscriptionPlan::query()
                ->trial()
                ->active()
                ->lockForUpdate()
                ->first();

            if (!$plan) {
                return null;
            }

            // Snapshot سهمیه‌های پلن

            $data = [

                'client_id' => $client->id,

                'subscription_plan_id' => $plan->id,

                'type' => 'trial',

                'plan_title_fa' => $plan->title_fa,

                'plan_title_en' => $plan->title_en,

                'price_rial' => 0,

                'status' => 'active',

                'starts_at' => $now,

                'expires_at' => $now->copy()
                    ->addDays($plan->duration_days),

            ];

            foreach (
                array_keys(SubscriptionPlan::OPERATIONS)
                as $operation
            ) {

                $limit = (int) $plan->getAttribute(
                    $operation . '_limit'
                );

                $data[$operation . '_limit'] = $limit;

                $data[$operation . '_remaining'] = $limit;
            }

            $subscription = ClientSubscription::create(
                $data
            );

            // ثبت سهمیه دریافتی هر قابلیت

            foreach (
                array_keys(SubscriptionPlan::OPERATIONS)
                as $operation
            ) {

                $limit = $subscription->limitFor(
                    $operation
                );

                if ($limit === 0) {
                    continue;
                }

                AiCreditTransaction::create([

                    'client_subscription_id' =>
                        $subscription->id,

                    'type' => 'grant',

                    'operation' => $operation,

                    'credits_delta' => $limit,

                    'balance_after' => $limit,

                    'event_key' =>
                        'subscription:'
                        . $subscription->id
                        . ':grant:'
                        . $operation,

                    'reason' => 'Free trial activation',

                ]);
            }

            return $subscription;
        });
    }

    /*
|--------------------------------------------------------------------------
| Activate Verified Paid Subscription
|--------------------------------------------------------------------------
*/

    public function activatePaidOrder(
        int $orderId
    ): ?ClientSubscription {

        $clientId = (int) SubscriptionOrder::query()
            ->findOrFail($orderId)
            ->client_id;

        return DB::transaction(function () use (
            $orderId,
            $clientId
        ) {

            /*
            |--------------------------------------------------------------------------
            | Lock Client and Order
            |--------------------------------------------------------------------------
            */

            $client = Client::query()
                ->lockForUpdate()
                ->findOrFail($clientId);

            $order = SubscriptionOrder::query()
                ->forClient($clientId)
                ->lockForUpdate()
                ->findOrFail($orderId);

            $payment = $order->payment()
                ->lockForUpdate()
                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | Validate Verified Payment
            |--------------------------------------------------------------------------
            */

            if (
                !$payment->isVerified()
                || $payment->gateway !== 'zarinpal'
                || $payment->currency !== 'IRR'
                || (int) $payment->amount_rial !== (int) $order->price_rial
                || !in_array($payment->verify_code, [100, 101], true)
                || blank($payment->authority)
                || blank($payment->ref_id)
                || $payment->verified_at === null
            ) {

                throw new RuntimeException(
                    'A valid verified payment is required.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Prevent Sandbox Activation in Production
            |--------------------------------------------------------------------------
            */

            if (
                $payment->isSandbox()
                && !app()->environment('local', 'testing', 'staging')
            ) {

                throw new RuntimeException(
                    'Sandbox subscription activation is not allowed.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Prevent Duplicate Activation
            |--------------------------------------------------------------------------
            */

            if ($order->isPaid()) {

                $subscription = ClientSubscription::query()
                    ->forClient($clientId)
                    ->where('type', 'paid')
                    ->findOrFail($order->client_subscription_id);

                app(ReferralDiscountService::class)
                    ->redeem($order);

                app(SubscriptionInvoiceService::class)
                    ->issueForPaidOrder($order->id);

                return $subscription;
            }

            if (!$order->isOpen()) {

                throw new RuntimeException(
                    'Verified order requires manual reconciliation.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Check Client Account
            |--------------------------------------------------------------------------
            */

            if (!$client->is_active) {

                $order->update([
                    'status' => 'payment_review',
                    'paid_at' => $payment->verified_at,
                ]);

                return null;
            }

            /*
            |--------------------------------------------------------------------------
            | Expire Previous Subscription
            |--------------------------------------------------------------------------
            */

            $now = now();

            $this->expireDueLocked(
                $clientId,
                $now
            );

            $previousSubscription = ClientSubscription::query()
                ->forClient($clientId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            $replacement = app(
                SubscriptionReplacementService::class
            );

            if (
                $previousSubscription
                && (
                    (int) $order->replaces_subscription_id
                        !== (int) $previousSubscription->id

                    || $replacement->hasUnsettledReservations(
                        $previousSubscription
                    )
                )
            ) {

                $order->update([
                    'status' => 'payment_review',
                    'paid_at' => $payment->verified_at,
                ]);

                return null;
            }

            $carried = $replacement->carryover(
                $order,
                $previousSubscription
            );

            if ($previousSubscription) {

                $replacement->closePrevious(
                    $order,
                    $previousSubscription,
                    $carried,
                    $now
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Create Subscription From Order Snapshot
            |--------------------------------------------------------------------------
            */

            $data = [

                'client_id' => $client->id,

                'subscription_plan_id' =>
                    $order->subscription_plan_id,

                'type' => 'paid',

                'plan_title_fa' => $order->plan_title_fa,

                'plan_title_en' => $order->plan_title_en,

                'price_rial' => $order->price_rial,

                'status' => 'active',

                'starts_at' => $now,

                'expires_at' => $now->copy()
                    ->addDays($order->duration_days),

            ];

            foreach (
                array_keys(SubscriptionPlan::OPERATIONS)
                as $operation
            ) {

                $limit = (int) $order->getAttribute(
                    $operation . '_limit'
                );

                $data[$operation . '_limit'] = $limit;

                $data[$operation . '_remaining'] = $limit;
            }

            $subscription = ClientSubscription::create(
                $data
            );

            /*
            |--------------------------------------------------------------------------
            | Grant Subscription Quotas
            |--------------------------------------------------------------------------
            */

            foreach (
                array_keys(SubscriptionPlan::OPERATIONS)
                as $operation
            ) {

                $limit = $subscription->limitFor($operation);

                if ($limit === 0) {
                    continue;
                }

                AiCreditTransaction::create([

                    'client_subscription_id' =>
                        $subscription->id,

                    'type' => 'grant',

                    'operation' => $operation,

                    'credits_delta' => $limit,

                    'balance_after' => $limit,

                    'event_key' =>
                        'subscription:'
                        . $subscription->id
                        . ':grant:'
                        . $operation,

                    'reason' => 'Paid subscription activation',

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Complete Order
            |--------------------------------------------------------------------------
            */
            $replacement->grantCarried(
                $order,
                $subscription,
                $carried
            );

            $order->update([

                'client_subscription_id' => $subscription->id,

                'carried_analysis' => $carried['analysis'],

                'carried_image' => $carried['image'],

                'carried_panorama' => $carried['panorama'],

                'status' => 'paid',

                'paid_at' => $payment->verified_at,

            ]);

            app(ReferralDiscountService::class)
                ->redeem($order);

            app(SubscriptionInvoiceService::class)
                ->issueForPaidOrder($order->id);

            /*
            |--------------------------------------------------------------------------
            | Queue Subscription Notification
            |--------------------------------------------------------------------------
            */

            $eventCode = $previousSubscription
                ? 'subscription_changed'
                : 'subscription_purchased';

            app(DunaNotificationService::class)->queue(
                clientId: $clientId,
                eventCode: $eventCode,
                reference: 'order:' . $order->id,
                context: [
                    'order_id' => $order->id,
                    'subscription_id' => $subscription->id,
                    'previous_subscription_id' =>
                        $previousSubscription?->id,
                ]
            );

            return $subscription;

        });
    }
    /*
    |--------------------------------------------------------------------------
    | Expire Subscription
    |--------------------------------------------------------------------------
    */

    public function expireForClient(
        int $clientId
    ): int {

        return DB::transaction(function () use ($clientId) {

            Client::query()
                ->lockForUpdate()
                ->findOrFail($clientId);

            return $this->expireDueLocked(
                $clientId,
                now()
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Expire Independent Quotas
    |--------------------------------------------------------------------------
    */

    private function expireDueLocked(
        int $clientId,
        CarbonInterface $now
    ): int {

        $subscription = ClientSubscription::query()
            ->forClient($clientId)
            ->where('status', 'active')
            ->where('expires_at', '<=', $now)
            ->lockForUpdate()
            ->first();

        if (!$subscription) {
            return 0;
        }

        if (
            app(SubscriptionReplacementService::class)
                ->protectsBalance($subscription)
        ) {
            return 0;
        }

        $updates = [
            'status' => 'expired',
        ];

        foreach (
            array_keys(SubscriptionPlan::OPERATIONS)
            as $operation
        ) {

            $remaining = $subscription->remainingFor(
                $operation
            );

            if ($remaining > 0) {

                AiCreditTransaction::create([

                    'client_subscription_id' =>
                        $subscription->id,

                    'type' => 'expire',

                    'operation' => $operation,

                    'credits_delta' => -$remaining,

                    'balance_after' => 0,

                    'event_key' =>
                        'subscription:'
                        . $subscription->id
                        . ':expire:'
                        . $operation,

                    'reason' => 'Subscription expired',

                ]);
            }

            $updates[$operation . '_remaining'] = 0;
        }

        $subscription->update($updates);

        return 1;
    }
}
