<?php

namespace App\Services\Billing;

use App\Models\AiCreditTransaction;
use App\Models\Client;
use App\Models\ClientSubscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SubscriptionInvoiceService
{
    public function issueForPaidOrder(
        int $orderId
    ): SubscriptionInvoice {

        $clientId = (int) SubscriptionOrder::query()
            ->findOrFail($orderId)
            ->client_id;

        return DB::transaction(function () use (
            $clientId,
            $orderId
        ) {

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
            | Validate Paid Order
            |--------------------------------------------------------------------------
            */

            if (
                !$order->isPaid()
                || !$payment->isVerified()
                || $payment->amount_rial !== $order->price_rial
                || $payment->currency !== 'IRR'
                || !in_array($payment->verify_code, [100, 101], true)
                || blank($payment->ref_id)
                || $order->paid_at === null
                || $payment->verified_at === null
                || !$order->client_subscription_id
            ) {

                throw new RuntimeException(
                    'A completed paid order is required.'
                );
            }

            if (
                $payment->isSandbox()
                && !app()->environment('local', 'testing', 'staging')
            ) {

                throw new RuntimeException(
                    'Sandbox invoices are not allowed.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Subscription
            |--------------------------------------------------------------------------
            */

            $subscription = ClientSubscription::query()

                ->forClient($clientId)

                ->where('type', 'paid')

                ->lockForUpdate()

                ->findOrFail(
                    $order->client_subscription_id
                );

            if (
                $subscription->price_rial !== $order->price_rial
                || (int) $subscription->subscription_plan_id
                !== (int) $order->subscription_plan_id
                || !$subscription->starts_at
                || !$subscription->expires_at
            ) {

                throw new RuntimeException(
                    'Subscription does not match paid order.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Preserve Existing Invoice Snapshot
            |--------------------------------------------------------------------------
            */

            $existing = $order->invoice()->first();

            if ($existing) {

                if (
                    (int) $existing->subscription_payment_id
                        !== (int) $payment->id

                    || (int) $existing->amount_rial
                        !== (int) $order->price_rial

                    || $existing->currency !== 'IRR'
                ) {

                    throw new RuntimeException(
                        'Invoice payment mismatch.'
                    );
                }

                foreach (
                    ['analysis', 'image', 'panorama']
                    as $operation
                ) {

                    $field = $operation . '_limit';

                    if (
                        (int) $existing->getAttribute($field)
                        !== (int) $order->getAttribute($field)
                    ) {

                        throw new RuntimeException(
                            'Invoice quota snapshot mismatch.'
                        );
                    }
                }

                return $existing;
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Purchased And Carried Quotas
            |--------------------------------------------------------------------------
            */

            foreach (
                ['analysis', 'image', 'panorama']
                as $operation
            ) {

                $purchased = (int) $order->getAttribute(
                    $operation . '_limit'
                );

                $carried = (int) $order->getAttribute(
                    'carried_' . $operation
                );

                $expected = $purchased + $carried;

                if (
                    $subscription->limitFor($operation)
                    < $expected
                ) {

                    throw new RuntimeException(
                        'Subscription quota does not match order.'
                    );
                }

                if ($carried > 0) {

                    $transferred = (int) AiCreditTransaction::query()

                        ->where(
                            'client_subscription_id',
                            $subscription->id
                        )

                        ->where('type', 'grant')

                        ->where('operation', $operation)

                        ->where(
                            'event_key',
                            'like',
                            'replacement:'
                            . $order->id
                            . ':'
                            . $operation
                            . ':in:%'
                        )

                        ->sum('credits_delta');

                    if ($transferred !== $carried) {

                        throw new RuntimeException(
                            'Subscription carryover ledger mismatch.'
                        );
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Generate Invoice Number
            |--------------------------------------------------------------------------
            */

            $prefix = $payment->isSandbox()
                ? 'DUNA-TEST-'
                : 'DUNA-';

            $invoiceNumber = $prefix

                . $payment->verified_at->format('Ymd')

                . '-'

                . str_pad(
                    (string) $order->id,
                    8,
                    '0',
                    STR_PAD_LEFT
                );

            /*
            |--------------------------------------------------------------------------
            | Issue Invoice
            |--------------------------------------------------------------------------
            */

            return $order->invoice()->create([

                'public_id' => (string) Str::uuid(),

                'invoice_number' => $invoiceNumber,

                'subscription_payment_id' => $payment->id,

                'client_name' => $client->name,

                'plan_title_fa' => $order->plan_title_fa,

                'plan_title_en' => $order->plan_title_en,

                'amount_rial' => $order->price_rial,

                'currency' => 'IRR',

                'duration_days' => $order->duration_days,

                'analysis_limit' => $order->analysis_limit,

                'image_limit' => $order->image_limit,

                'panorama_limit' => $order->panorama_limit,

                'payment_gateway' => $payment->gateway,

                'payment_mode' => $payment->gateway_mode,

                'payment_ref_id' => $payment->ref_id,

                'subscription_starts_at' =>
                    $subscription->starts_at,

                'subscription_expires_at' =>
                    $subscription->expires_at,

                'paid_at' => $order->paid_at,

                'issued_at' => now(),

            ]);

        });
    }
}
