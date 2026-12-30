<?php

namespace App\Services\Billing;

use App\Models\Client;
use App\Models\ClientReferralReward;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ReferralDiscountService
{
    private function assertTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'Discount operations require a transaction.'
            );
        }
    }

    public function lockAvailable(
        int $clientId,
        ?int $rewardId
    ): ?ClientReferralReward {

        $this->assertTransaction();

        if ($rewardId === null) {
            return null;
        }

        $reward = ClientReferralReward::query()
            ->where('client_id', $clientId)
            ->whereKey($rewardId)
            ->where('discount_status', 'available')
            ->where('discount_percent', '>', 0)
            ->where('discount_percent', '<=', 99)
            ->lockForUpdate()
            ->first();

        if (!$reward) {
            throw ValidationException::withMessages([
                'referral_reward_id' =>
                    'The selected referral discount is not available.',
            ]);
        }

        return $reward;
    }

    public function snapshot(
        int $originalPrice,
        ?ClientReferralReward $reward
    ): array {

        if (
            $originalPrice < 10
            || $originalPrice % 10 !== 0
        ) {
            throw new RuntimeException('Invalid plan price.');
        }

        $percent = $reward
            ? (int) $reward->discount_percent
            : 0;

        if ($reward && ($percent < 1 || $percent > 99)) {
            throw new RuntimeException('Invalid discount percentage.');
        }

        // Calculate in whole tomans without floating-point arithmetic.
        $toman = intdiv($originalPrice, 10);

        $discountToman =
            intdiv($toman, 100) * $percent
            + intdiv(($toman % 100) * $percent, 100);

        $discountRial = $discountToman * 10;

        $finalPrice = $originalPrice - $discountRial;

        if (
            $reward
            && ($discountRial < 10 || $finalPrice < 10)
        ) {
            throw ValidationException::withMessages([
                'referral_reward_id' =>
                    'This discount cannot be applied to the selected plan.',
            ]);
        }

        return [
            'original_price_rial' => $originalPrice,
            'discount_percent' => $percent,
            'discount_rial' => $discountRial,
            'referral_reward_id' => $reward?->id,
            'price_rial' => $finalPrice,
        ];
    }

    public function reserve(
        SubscriptionOrder $order,
        ?ClientReferralReward $reward
    ): void {

        $this->assertTransaction();

        if (!$reward) {
            return;
        }

        if (
            $order->status !== 'pending'
            || (int) $reward->client_id !== (int) $order->client_id
            || (int) $reward->id !== (int) $order->referral_reward_id
            || $reward->discount_status !== 'available'
            || (int) $reward->discount_percent !==
                (int) $order->discount_percent
        ) {
            throw new RuntimeException(
                'Invalid referral discount reservation.'
            );
        }

        $reward->update([
            'discount_status' => 'reserved',
            'discount_order_id' => $order->id,
            'discount_reserved_at' => now(),
            'discount_redeemed_at' => null,
        ]);
    }

    public function redeem(SubscriptionOrder $order): void
    {
        $this->assertTransaction();

        if ($order->referral_reward_id === null) {
            return;
        }

        if (!$order->isPaid()) {
            throw new RuntimeException(
                'Only a paid order can redeem a discount.'
            );
        }

        $reward = ClientReferralReward::query()
            ->whereKey($order->referral_reward_id)
            ->where('client_id', $order->client_id)
            ->lockForUpdate()
            ->firstOrFail();

        if (
            (int) $reward->discount_order_id !== (int) $order->id
            || (int) $reward->discount_percent !==
                (int) $order->discount_percent
        ) {
            throw new RuntimeException(
                'Referral discount reservation mismatch.'
            );
        }

        if ($reward->discount_status === 'redeemed') {
            return;
        }

        if ($reward->discount_status !== 'reserved') {
            throw new RuntimeException(
                'Referral discount is not reserved.'
            );
        }

        $reward->update([
            'discount_status' => 'redeemed',
            'discount_redeemed_at' => now(),
        ]);
    }


    public function releaseWithoutPayment(
        SubscriptionOrder $order
    ): bool {

        $this->assertTransaction();

        if (
            $order->paid_at !== null
            || $order->payment()->exists()
        ) {
            return false;
        }

        return $this->releaseReservation($order);
    }

    public function releaseRejectedPayment(
        SubscriptionOrder $order,
        SubscriptionPayment $payment
    ): bool {

        $this->assertTransaction();

        if (
            !$payment->exists
            || (int) $payment->subscription_order_id !== (int) $order->id
            || $payment->status !== 'failed'
            || $payment->error_code !== 'zarinpal_request_rejected'
            || $payment->authority !== null
            || $payment->ref_id !== null
            || $payment->verified_at !== null
            || $order->paid_at !== null
        ) {
            return false;
        }

        return $this->releaseReservation($order);
    }

    private function releaseReservation(
        SubscriptionOrder $order
    ): bool {

        $this->assertTransaction();

        if (
            $order->referral_reward_id === null
            || !in_array(
                $order->status,
                ['cancelled', 'expired'],
                true
            )
            || $order->paid_at !== null
        ) {
            return false;
        }

        $reward = ClientReferralReward::query()
            ->whereKey($order->referral_reward_id)
            ->where('client_id', $order->client_id)
            ->lockForUpdate()
            ->firstOrFail();

        if (
            $reward->discount_status !== 'reserved'
            || (int) $reward->discount_order_id !== (int) $order->id
        ) {
            return false;
        }

        $reward->update([
            'discount_status' => 'available',
            'discount_order_id' => null,
            'discount_reserved_at' => null,
            'discount_redeemed_at' => null,
        ]);

        return true;
    }

    public function releaseAbandoned(
        int $rewardId
    ): bool {

        $candidate = ClientReferralReward::query()
            ->whereKey($rewardId)
            ->where('discount_status', 'reserved')
            ->first();

        if (!$candidate || !$candidate->discount_order_id) {
            return false;
        }

        return DB::transaction(function () use ($candidate) {

            Client::query()
                ->lockForUpdate()
                ->findOrFail($candidate->client_id);

            $order = SubscriptionOrder::query()
                ->forClient($candidate->client_id)
                ->lockForUpdate()
                ->findOrFail($candidate->discount_order_id);

            if (
                (int) $order->referral_reward_id !== (int) $candidate->id
                || $order->paid_at !== null
            ) {
                return false;
            }

            $payment = $order->payment()
                ->lockForUpdate()
                ->first();

            if (
                $order->status === 'pending'
                && $order->expires_at->lte(now())
                && !$payment
            ) {
                $order->update([
                    'status' => 'expired',
                ]);
            }

            if ($payment) {
                return $this->releaseRejectedPayment(
                    $order,
                    $payment
                );
            }

            return $this->releaseWithoutPayment($order);

        }, 3);
    }
}
