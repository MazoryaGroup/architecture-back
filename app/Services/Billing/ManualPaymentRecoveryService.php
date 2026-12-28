<?php

namespace App\Services\Billing;

use App\Models\Client;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Billing\Providers\ZarinpalProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ManualPaymentRecoveryService
{
    public function __construct(
        private ZarinpalProvider $provider
    ) {}

    public function queueRetry(
        int $paymentId,
        User $admin
    ): bool {

        abort_unless(
            $admin->role === 'admin'
            && (bool) $admin->is_active,
            403
        );

        $reference = SubscriptionPayment::query()

            ->with('order')

            ->where('gateway', 'zarinpal')

            ->findOrFail($paymentId);

        $mode = $this->provider->gatewayMode();

        $queued = DB::transaction(function () use (
            $reference,
            $paymentId,
            $mode
        ) {

            $clientId = (int) $reference->order->client_id;

            Client::query()
                ->lockForUpdate()
                ->findOrFail($clientId);

            $order = SubscriptionOrder::query()

                ->forClient($clientId)

                ->lockForUpdate()

                ->findOrFail(
                    $reference->subscription_order_id
                );

            $payment = $order->payment()

                ->whereKey($paymentId)

                ->lockForUpdate()

                ->firstOrFail();

            if (
                !$order->isOpen()

                || $payment->gateway !== 'zarinpal'

                || $payment->gateway_mode !== $mode

                || $payment->recovery_status !== 'manual_review'

                || $payment->currency !== 'IRR'

                || $payment->amount_rial !== $order->price_rial

                || blank($payment->authority)

                || $payment->recovery_attempts >= 65535

                || !in_array($payment->status, [
                    'pending',
                    'review',
                    'verification_pending',
                    'verified',
                ], true)
            ) {
                return false;
            }

            if (
                $payment->recovery_last_at?->gt(
                    now()->subMinutes(5)
                )
            ) {
                return false;
            }

            if (
                filled($payment->recovery_token)
                && (
                    !$payment->recovery_next_at

                    || $payment->recovery_next_at->isFuture()
                )
            ) {
                return false;
            }

            if (
                $payment->status === 'verification_pending'
                && $payment->updated_at?->gt(
                    now()->subSeconds(90)
                )
            ) {
                return false;
            }

            if (!hash_equals(

                $this->provider->merchantFingerprint($mode),

                (string) $payment->merchant_fingerprint

            )) {
                return false;
            }

            // Validate authority without a gateway request.

            $this->provider->paymentUrl(
                $mode,
                $payment->authority
            );

            DB::table('subscription_payments')

                ->where('id', $payment->id)

                ->update([
                    'recovery_status' => 'manual_retry',
                    'recovery_next_at' => now(),
                    'recovery_token' => null,
                ]);

            return true;

        }, 3);

        if ($queued) {

            Log::info('Manual payment recovery queued.', [
                'admin_id' => $admin->id,
                'payment_id' => $paymentId,
            ]);
        }

        return $queued;
    }
}
