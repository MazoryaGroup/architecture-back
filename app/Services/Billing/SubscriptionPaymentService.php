<?php

namespace App\Services\Billing;

use App\Models\Client;
use App\Models\ClientSubscription;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPayment;
use App\Services\Billing\Providers\ZarinpalProvider;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SubscriptionPaymentService
{
    public function __construct(
        private ZarinpalProvider $provider,
        private SubscriptionService $subscriptions
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Start Payment
    |--------------------------------------------------------------------------
    */

    public function startPayment(
        int $clientId,
        string $publicId
    ): array {

        /*
        |--------------------------------------------------------------------------
        | Reserve Payment Record
        |--------------------------------------------------------------------------
        */

        [$order, $payment, $shouldSend] =
            DB::transaction(function () use (
                $clientId,
                $publicId
            ) {

                $client = Client::query()
                    ->lockForUpdate()
                    ->findOrFail($clientId);

                abort_unless(
                    $client->is_active,
                    403,
                    'Account is inactive.'
                );

                $order = SubscriptionOrder::query()
                    ->forClient($clientId)
                    ->where('public_id', $publicId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $payment = $order->payment()
                    ->lockForUpdate()
                    ->first();

                /*
                |--------------------------------------------------------------------------
                | Existing Payment
                |--------------------------------------------------------------------------
                */

                if ($payment) {

                    if (
                        $payment->amount_rial !== $order->price_rial
                        || $payment->currency !== 'IRR'
                        || $payment->gateway !== 'zarinpal'
                    ) {

                        throw new RuntimeException(
                            'Payment information does not match order.'
                        );
                    }

                    if ($payment->status === 'pending') {

                        $this->assertCompatibleSubscription(
                            $clientId,
                            $order
                        );
                    }

                    return [
                        $order,
                        $payment,
                        false,
                    ];
                }

                /*
                |--------------------------------------------------------------------------
                | Validate Order
                |--------------------------------------------------------------------------
                */

                if (
                    $order->status !== 'pending'
                    || $order->expires_at->lte(now())
                ) {

                    abort(
                        409,
                        'Order is no longer payable.'
                    );
                }

                $this->assertCompatibleSubscription($clientId, $order);

                /*
                |--------------------------------------------------------------------------
                | Create Payment
                |--------------------------------------------------------------------------
                */

                $mode = $this->provider->gatewayMode();

                $payment = $order->payment()->create([

                    'gateway' => 'zarinpal',

                    'gateway_mode' => $mode,

                    'amount_rial' => $order->price_rial,

                    'currency' => 'IRR',

                    'merchant_fingerprint' =>
                        $this->provider->merchantFingerprint($mode),

                    'status' => 'requesting',

                    'initiated_at' => now(),

                ]);

                return [
                    $order,
                    $payment,
                    true,
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | Return Existing Payment Without New Gateway Request
        |--------------------------------------------------------------------------
        */

        if (!$shouldSend) {

            return $this->paymentResult(
                $order,
                $payment
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Send Request Outside Database Transaction
        |--------------------------------------------------------------------------
        */

        try {

            $response = $this->provider->requestPayment(

                $payment->gateway_mode,

                $payment->amount_rial,

                'DUNA Subscription - ' . $order->public_id,

                $order->public_id,

                $payment->merchant_fingerprint
            );

        } catch (Throwable $exception) {

            return $this->markRequestForReview(
                $clientId,
                $order->id
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Store Gateway Response
        |--------------------------------------------------------------------------
        */

        return DB::transaction(function () use (
            $clientId,
            $order,
            $response
        ) {

            [$lockedOrder, $lockedPayment] =
                $this->lockOrderPayment(
                    $clientId,
                    $order->id
                );

            if (
                $lockedPayment->status !== 'requesting'
            ) {

                return $this->paymentResult(
                    $lockedOrder,
                    $lockedPayment
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Request Rejected
            |--------------------------------------------------------------------------
            */

            if (!$response['accepted']) {

                $code = (int) $response['code'];

                $definitiveRejection = in_array(
                    $code,
                    [
                        -9,
                        -10,
                        -11,
                        -12,
                        -13,
                        -14,
                        -15,
                        -16,
                        -17,
                        -18,
                        -19,
                        -40,
                        -41,
                    ],
                    true
                );

                $lockedPayment->update([

                    'status' => $definitiveRejection
                        ? 'failed'
                        : 'review',

                    'request_code' => $code,

                    'error_code' => $definitiveRejection
                        ? 'zarinpal_request_rejected'
                        : 'zarinpal_request_unknown',

                    'error_message' =>
                        'Payment request was not accepted.',
                ]);

                if ($lockedOrder->isOpen()) {

                    $lockedOrder->update([

                        'status' => $definitiveRejection
                            ? 'cancelled'
                            : 'payment_review',
                    ]);
                }

                if ($definitiveRejection) {

                    app(ReferralDiscountService::class)
                        ->releaseRejectedPayment(
                            $lockedOrder,
                            $lockedPayment
                        );
                }

                return $this->paymentResult(
                    $lockedOrder,
                    $lockedPayment
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Store Authority
            |--------------------------------------------------------------------------
            */

            $lockedPayment->update([

                'authority' => $response['authority'],

                'request_code' => $response['code'],

                'fee_rial' => $response['fee_rial'],

                'status' => 'pending',

                'error_code' => null,

                'error_message' => null,

            ]);

            return $this->paymentResult(
                $lockedOrder,
                $lockedPayment
            );

        });
    }

    /*
    |--------------------------------------------------------------------------
    | Lock Existing Order and Payment
    |--------------------------------------------------------------------------
    */

    private function lockOrderPayment(
        int $clientId,
        int $orderId
    ): array {

        Client::query()
            ->lockForUpdate()
            ->findOrFail($clientId);

        $order = SubscriptionOrder::query()
            ->forClient($clientId)
            ->lockForUpdate()
            ->findOrFail($orderId);

        $payment = $order->payment()
            ->lockForUpdate()
            ->firstOrFail();

        return [$order, $payment];
    }

    /*
    |--------------------------------------------------------------------------
    | Active Subscription Guard
    |--------------------------------------------------------------------------
    */

    private function assertCompatibleSubscription(
        int $clientId,
        SubscriptionOrder $order
    ): void {

        $this->subscriptions->expireForClient(
            $clientId
        );

        $active = ClientSubscription::query()
            ->forClient($clientId)
            ->where('status', 'active')
            ->lockForUpdate()
            ->first();

        if (
            $active
            && (int) $order->replaces_subscription_id !== (int) $active->id
        ) {

            abort(
                409,
                'The active subscription has changed. Review the order.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Uncertain Gateway Response
    |--------------------------------------------------------------------------
    */

    private function markRequestForReview(
        int $clientId,
        int $orderId
    ): array {

        return DB::transaction(function () use (
            $clientId,
            $orderId
        ) {

            [$order, $payment] =
                $this->lockOrderPayment(
                    $clientId,
                    $orderId
                );

            if ($payment->status === 'requesting') {

                $payment->update([

                    'status' => 'review',

                    'error_code' =>
                        'zarinpal_request_unknown',

                    'error_message' =>
                        'Payment request requires reconciliation.',

                ]);

                if ($order->isOpen()) {

                    $order->update([
                        'status' => 'payment_review',
                    ]);
                }
            }

            return $this->paymentResult(
                $order,
                $payment
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Result
    |--------------------------------------------------------------------------
    */

    private function paymentResult(
        SubscriptionOrder $order,
        SubscriptionPayment $payment
    ): array {

        $paymentUrl = null;

        if (
            $order->status === 'pending'
            && $order->expires_at->gt(now())
            && $payment->status === 'pending'
            && filled($payment->authority)
        ) {

            $fingerprint = $this->provider
                ->merchantFingerprint(
                    $payment->gateway_mode
                );

            if (hash_equals(
                (string) $payment->merchant_fingerprint,
                $fingerprint
            )) {

                $paymentUrl = $this->provider->paymentUrl(

                    $payment->gateway_mode,

                    $payment->authority

                );
            }
        }

        return [

            'order' => $order,

            'payment' => $payment,

            'payment_url' => $paymentUrl,

        ];
    }
    /*
|--------------------------------------------------------------------------
| Payment Recovery
|--------------------------------------------------------------------------
*/

    public function recoverPayment(
        int $paymentId
    ): array {

        $payment = SubscriptionPayment::query()

            ->where('gateway', 'zarinpal')

            ->with('order')

            ->findOrFail($paymentId);

        $order = $payment->order;

        if (
            !$order
            || $payment->currency !== 'IRR'
            || $payment->amount_rial !== $order->price_rial
        ) {
            throw new RuntimeException(
                'Payment information does not match order.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Recover Previously Verified Payment
        |--------------------------------------------------------------------------
        */

        if ($payment->isVerified()) {

            $result = $this->fulfillVerifiedOrder(
                (int) $order->client_id,
                (int) $order->id
            );

            return $result + [

                    'recovery_status' =>
                        $result['subscription_activated']
                            ? 'fulfilled'
                            : 'verified_unfulfilled',

                    'gateway_status' => null,
                ];
        }

        /*
        |--------------------------------------------------------------------------
        | Check Recoverable Order
        |--------------------------------------------------------------------------
        */

        if (!$order->isOpen()) {

            return $this->callbackResult(
                    $order,
                    $payment
                ) + [
                    'recovery_status' => 'skipped',
                    'gateway_status' => null,
                ];
        }

        if (blank($payment->authority)) {

            return $this->callbackResult(
                    $order,
                    $payment
                ) + [
                    'recovery_status' => 'manual_review',
                    'gateway_status' => null,
                ];
        }

        if (!in_array($payment->status, [
            'pending',
            'review',
            'verification_pending',
        ], true)) {

            return $this->callbackResult(
                    $order,
                    $payment
                ) + [
                    'recovery_status' => 'skipped',
                    'gateway_status' => null,
                ];
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent Concurrent Verification
        |--------------------------------------------------------------------------
        */

        if (
            $payment->status === 'verification_pending'
            && $payment->updated_at?->gt(
                now()->subSeconds(90)
            )
        ) {

            return $this->callbackResult(
                    $order,
                    $payment
                ) + [
                    'recovery_status' => 'busy',
                    'gateway_status' => null,
                ];
        }

        /*
        |--------------------------------------------------------------------------
        | Check Gateway Status
        |--------------------------------------------------------------------------
        */

        try {

            $inquiry = $this->provider->inquirePayment(

                $payment->gateway_mode,

                $payment->authority,

                (string) $payment->merchant_fingerprint

            );

        } catch (Throwable $exception) {

            return $this->callbackResult(
                    $order,
                    $payment
                ) + [
                    'recovery_status' => 'inquiry_unavailable',
                    'gateway_status' => null,
                ];
        }

        $status = $inquiry['status'] ?? null;

        /*
        |--------------------------------------------------------------------------
        | Verify Confirmed Gateway Transactions
        |--------------------------------------------------------------------------
        */

        if (in_array($status, [
            'PAID',
            'VERIFIED',
        ], true)) {

            $result = $this->verifyKnownPayment(
                $payment->authority
            );

            return $result + [

                    'recovery_status' =>
                        $result['subscription_activated']
                            ? 'fulfilled'
                            : (
                        $result['payment']->isVerified()
                            ? 'verified_unfulfilled'
                            : 'verification_review'
                        ),

                    'gateway_status' => $status,
                ];
        }

        /*
        |--------------------------------------------------------------------------
        | Waiting or Manual Review
        |--------------------------------------------------------------------------
        */

        $recoveryStatus = match ($status) {

            'IN_BANK' => 'waiting',

            'REVERSED' => 'manual_review',

            'FAILED' => $order->expires_at->gt(now())
                ? 'waiting'
                : 'manual_review',

            default => 'inquiry_unavailable',
        };

        return $this->callbackResult(
                $order,
                $payment
            ) + [

                'recovery_status' => $recoveryStatus,

                'gateway_status' => $status,
            ];
    }
    /*
|--------------------------------------------------------------------------
| Handle Zarinpal Callback
|--------------------------------------------------------------------------
*/

    public function handleCallback(
        string $authority,
        string $callbackStatus
    ): array {

        if (
            !preg_match('/^[AS][A-Za-z0-9]{35}$/', $authority)
            || !in_array($callbackStatus, ['OK', 'NOK'], true)
        ) {
            abort(422, 'Invalid payment callback.');
        }

        return $this->verifyKnownPayment(
            $authority,
            $callbackStatus
        );
    }

    private function verifyKnownPayment(
        string $authority,
        ?string $callbackStatus = null
    ): array {

        $mode = str_starts_with($authority, 'S')
            ? 'sandbox'
            : 'live';


        /*
        |--------------------------------------------------------------------------
        | Locate Payment
        |--------------------------------------------------------------------------
        */

        $reference = SubscriptionPayment::query()
            ->where('gateway', 'zarinpal')
            ->where('gateway_mode', $mode)
            ->where('authority', $authority)
            ->firstOrFail();

        $originalOrder = $reference->order()
            ->firstOrFail();

        $clientId = (int) $originalOrder->client_id;

        $orderId = (int) $originalOrder->id;

        /*
        |--------------------------------------------------------------------------
        | Reserve Verification
        |--------------------------------------------------------------------------
        */

        [$order, $payment, $shouldVerify] =
            DB::transaction(function () use (
                $clientId,
                $orderId,
                $authority,
                $mode,
                $callbackStatus
            ) {

                [$order, $payment] =
                    $this->lockOrderPayment(
                        $clientId,
                        $orderId
                    );

                if (
                    $payment->gateway !== 'zarinpal'
                    || $payment->gateway_mode !== $mode
                    || $payment->authority !== $authority
                    || $payment->currency !== 'IRR'
                    || $payment->amount_rial !== $order->price_rial
                ) {

                    throw new RuntimeException(
                        'Payment information does not match order.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Previously Verified
                |--------------------------------------------------------------------------
                */

                if ($payment->isVerified()) {

                    return [
                        $order,
                        $payment,
                        false,
                    ];
                }
                if (
                    $callbackStatus === null
                    && (
                        !$order->isOpen()
                        || !in_array($payment->status, [
                            'pending',
                            'review',
                            'verification_pending',
                        ], true)
                    )
                ) {

                    return [
                        $order,
                        $payment,
                        false,
                    ];
                }

                /*
                |--------------------------------------------------------------------------
                | Unsuccessful Browser Callback
                |--------------------------------------------------------------------------
                */

                if ($callbackStatus === 'NOK') {

                    // NOK alone is not trusted as final payment proof.

                    if (
                        $payment->status !== 'verification_pending'
                        && $payment->callback_status !== 'OK'
                    ) {

                        $payment->update([

                            'callback_status' => 'NOK',

                            'callback_received_at' => now(),

                        ]);
                    }

                    return [
                        $order,
                        $payment,
                        false,
                    ];
                }

                /*
                |--------------------------------------------------------------------------
                | Prevent Concurrent Verification
                |--------------------------------------------------------------------------
                */

                if (
                    $payment->status === 'verification_pending'
                    && $payment->updated_at?->gt(
                        now()->subSeconds(90)
                    )
                ) {

                    return [
                        $order,
                        $payment,
                        false,
                    ];
                }

                $updates = [
                    'status' => 'verification_pending',
                ];

                if ($callbackStatus === 'OK') {

                    $updates['callback_status'] = 'OK';

                    $updates['callback_received_at'] = now();
                }

                $payment->update($updates);

                return [
                    $order,
                    $payment,
                    true,
                ];

            });

        /*
        |--------------------------------------------------------------------------
        | No New Verification Required
        |--------------------------------------------------------------------------
        */

        if (!$shouldVerify) {

            if ($payment->isVerified()) {

                return $this->fulfillVerifiedOrder(
                    $clientId,
                    $orderId
                );
            }

            return $this->callbackResult(
                $order,
                $payment
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Verify With Zarinpal
        |--------------------------------------------------------------------------
        */

        try {

            $response = $this->provider->verifyPayment(

                $payment->gateway_mode,

                $payment->authority,

                $payment->amount_rial,

                (string) $payment->merchant_fingerprint

            );

        } catch (Throwable $exception) {

            return $this->markVerificationForReview(
                $clientId,
                $orderId
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Persist Verification Before Activation
        |--------------------------------------------------------------------------
        */

        [$order, $payment] =
            DB::transaction(function () use (
                $clientId,
                $orderId,
                $response
            ) {

                [$order, $payment] =
                    $this->lockOrderPayment(
                        $clientId,
                        $orderId
                    );

                if ($payment->isVerified()) {

                    return [$order, $payment];
                }

                if (!$response['verified']) {

                    if ($payment->status === 'verification_pending') {

                        $payment->update([

                            'status' => 'review',

                            'verify_code' => $response['code'],

                            'error_code' =>
                                'zarinpal_verify_not_confirmed',

                            'error_message' =>
                                'Payment verification requires review.',

                        ]);

                        if ($order->isOpen()) {

                            $order->update([
                                'status' => 'payment_review',
                            ]);
                        }
                    }

                    return [$order, $payment];
                }

                /*
                |--------------------------------------------------------------------------
                | Verified Payment
                |--------------------------------------------------------------------------
                */

                $payment->update([

                    'status' => 'verified',

                    'verify_code' => $response['code'],

                    'ref_id' => $response['ref_id'],

                    'fee_rial' =>
                        $response['fee_rial']
                        ?? $payment->fee_rial,

                    'verified_at' => now(),

                    'error_code' => null,

                    'error_message' => null,

                ]);

                if ($order->isOpen()) {

                    $order->update([

                        'status' => 'payment_review',

                        'paid_at' => $payment->verified_at,

                    ]);
                }

                return [$order, $payment];

            });

        /*
        |--------------------------------------------------------------------------
        | Activate Subscription
        |--------------------------------------------------------------------------
        */

        if ($payment->isVerified()) {

            return $this->fulfillVerifiedOrder(
                $clientId,
                $orderId
            );
        }

        return $this->callbackResult(
            $order,
            $payment
        );
    }
    /*
|--------------------------------------------------------------------------
| Fulfill Verified Order
|--------------------------------------------------------------------------
*/

    private function fulfillVerifiedOrder(
        int $clientId,
        int $orderId
    ): array {

        try {

            $this->subscriptions->activatePaidOrder(
                $orderId
            );

        } catch (Throwable $exception) {

            // Verified payment remains stored for reconciliation.

            \Illuminate\Support\Facades\Log::warning(
                'Subscription fulfillment requires review.',
                [
                    'order_id' => $orderId,
                    'exception_class' => get_class($exception),
                ]
            );
        }

        $order = SubscriptionOrder::query()
            ->forClient($clientId)
            ->findOrFail($orderId);

        $payment = $order->payment()
            ->firstOrFail();

        return $this->callbackResult(
            $order,
            $payment
        );
    }
    /*
|--------------------------------------------------------------------------
| Verification Requires Review
|--------------------------------------------------------------------------
*/

    private function markVerificationForReview(
        int $clientId,
        int $orderId
    ): array {

        return DB::transaction(function () use (
            $clientId,
            $orderId
        ) {

            [$order, $payment] =
                $this->lockOrderPayment(
                    $clientId,
                    $orderId
                );

            if ($payment->status === 'verification_pending') {

                $payment->update([

                    'status' => 'review',

                    'error_code' =>
                        'zarinpal_verification_unknown',

                    'error_message' =>
                        'Payment verification requires reconciliation.',

                ]);

                if ($order->isOpen()) {

                    $order->update([
                        'status' => 'payment_review',
                    ]);
                }
            }

            return $this->callbackResult(
                $order,
                $payment
            );
        });
    }
    /*
|--------------------------------------------------------------------------
| Callback Result
|--------------------------------------------------------------------------
*/

    private function callbackResult(
        SubscriptionOrder $order,
        SubscriptionPayment $payment
    ): array {

        return [

            'order' => $order,

            'payment' => $payment,

            'payment_url' => null,

            'subscription_activated' =>
                $order->status === 'paid'
                && $order->client_subscription_id !== null,

        ];
    }
}
