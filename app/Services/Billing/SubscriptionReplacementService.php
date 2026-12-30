<?php

namespace App\Services\Billing;

use App\Models\AiCreditTransaction;
use App\Models\ClientSubscription;
use App\Models\SubscriptionOrder;
use App\Models\SubscriptionPlan;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SubscriptionReplacementService
{
    public function protectsBalance(
        ClientSubscription $subscription
    ): bool {

        if (
            $subscription->status !== 'active'
            || !$subscription->expires_at
        ) {
            return false;
        }

        $modes = app()->environment(
            'local',
            'testing',
            'staging'
        ) ? ['sandbox', 'live'] : ['live'];

        return SubscriptionOrder::query()

            ->forClient($subscription->client_id)

            ->where(
                'replaces_subscription_id',
                $subscription->id
            )

            ->open()

            ->whereHas('payment', function ($payment) use (
                $subscription,
                $modes
            ) {

                $payment
                    ->where('status', 'verified')
                    ->where('gateway', 'zarinpal')
                    ->where('currency', 'IRR')
                    ->whereIn('gateway_mode', $modes)
                    ->whereIn('verify_code', [100, 101])
                    ->whereNotNull('authority')
                    ->whereNotNull('ref_id')
                    ->whereColumn(
                        'subscription_payments.amount_rial',
                        'subscription_orders.price_rial'
                    )
                    ->where(
                        'verified_at',
                        '<',
                        $subscription->expires_at
                    );

            })

            ->exists();
    }

    public function hasUnsettledReservations(
        ClientSubscription $subscription
    ): bool {

        return AiCreditTransaction::query()

            ->where(
                'client_subscription_id',
                $subscription->id
            )

            ->where('type', 'reserve')

            ->whereNotExists(function ($query) {

                $query->selectRaw('1')

                    ->from(
                        'ai_credit_transactions as settlement'
                    )

                    ->whereColumn(
                        'settlement.settlement_job_key',
                        'ai_credit_transactions.ai_design_job_id'
                    );

            })

            ->exists();
    }

    private function assertTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'Subscription replacement requires a transaction.'
            );
        }
    }

    public function carryover(
        SubscriptionOrder $order,
        ?ClientSubscription $previous
    ): array {

        $this->assertTransaction();

        $result = [];

        foreach (
            array_keys(SubscriptionPlan::OPERATIONS)
            as $operation
        ) {

            $amount = $previous
                ? $previous->remainingFor($operation)
                : 0;

            $base = (int) $order->getAttribute(
                $operation . '_limit'
            );

            if (
                $amount < 0
                || $base < 0
                || $base + $amount > 4294967295
            ) {
                throw new RuntimeException(
                    'Combined subscription quota exceeds supported range.'
                );
            }

            $result[$operation] = $amount;
        }

        return $result;
    }

    public function closePrevious(
        SubscriptionOrder $order,
        ClientSubscription $previous,
        array $carried,
        CarbonInterface $now
    ): void {

        $this->assertTransaction();

        if (
            (int) $previous->client_id !== (int) $order->client_id
            || (int) $previous->id !== (int) $order->replaces_subscription_id
            || $previous->status !== 'active'
            || $this->hasUnsettledReservations($previous)
        ) {
            throw new RuntimeException(
                'Previous subscription cannot be replaced.'
            );
        }

        $updates = [
            'status' => 'cancelled',
            'cancelled_at' => $now,
        ];

        foreach (
            array_keys(SubscriptionPlan::OPERATIONS)
            as $operation
        ) {

            $amount = (int) $carried[$operation];

            if ($amount !== $previous->remainingFor($operation)) {
                throw new RuntimeException(
                    'Subscription carryover balance mismatch.'
                );
            }

            $this->recordMovement(
                $order,
                $previous,
                $operation,
                $amount,
                false
            );

            $updates[$operation . '_remaining'] = 0;
        }

        $previous->update($updates);
    }

    public function grantCarried(
        SubscriptionOrder $order,
        ClientSubscription $subscription,
        array $carried
    ): void {

        $this->assertTransaction();

        $updates = [];

        foreach ($carried as $operation => $amount) {

            if ($amount === 0) {
                continue;
            }

            $limit = $subscription->limitFor($operation);

            $remaining = $subscription->remainingFor($operation);

            if (
                $limit + $amount > 4294967295
                || $remaining + $amount > $limit + $amount
            ) {
                throw new RuntimeException(
                    'Invalid carried subscription quota.'
                );
            }

            $this->recordMovement(
                $order,
                $subscription,
                $operation,
                $amount,
                true
            );

            $updates[$operation . '_limit'] =
                $limit + $amount;

            $updates[$operation . '_remaining'] =
                $remaining + $amount;
        }

        if ($updates !== []) {
            $subscription->update($updates);
        }
    }

    private function recordMovement(
        SubscriptionOrder $order,
        ClientSubscription $subscription,
        string $operation,
        int $amount,
        bool $incoming
    ): void {

        $balance = $subscription->remainingFor(
            $operation
        );

        $part = 0;

        // The existing ledger uses signed integer deltas.
        while ($amount > 0) {

            $part++;

            $chunk = min(
                $amount,
                2147483647
            );

            $delta = $incoming
                ? $chunk
                : -$chunk;

            $balance += $delta;

            AiCreditTransaction::create([

                'client_subscription_id' =>
                    $subscription->id,

                'type' => $incoming
                    ? 'grant'
                    : 'expire',

                'operation' => $operation,

                'credits_delta' => $delta,

                'balance_after' => $balance,

                'event_key' =>
                    'replacement:'
                    . $order->id
                    . ':'
                    . $operation
                    . ':'
                    . ($incoming ? 'in' : 'out')
                    . ':'
                    . $part,

                'reason' => $incoming
                    ? 'Subscription replacement: transfer in'
                    : 'Subscription replacement: transfer out',

            ]);

            $amount -= $chunk;
        }
    }
}
