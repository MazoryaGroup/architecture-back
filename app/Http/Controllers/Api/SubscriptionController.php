<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\ClientSubscription;
use App\Services\Billing\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptions
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Available Plans
    |--------------------------------------------------------------------------
    */

    public function plans(Request $request)
    {
        $lang = $this->language($request);

        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (SubscriptionPlan $plan) => [

                'id' => $plan->id,

                'slug' => $plan->slug,

                'type' => $plan->type,

                'title' => $plan->{'title_' . $lang},

                'description' => $plan->{'description_' . $lang},

                'price_rial' => (int) $plan->price_rial,

                'price_toman' => intdiv(
                    (int) $plan->price_rial,
                    10
                ),

                'duration_days' => (int) $plan->duration_days,

                'purchasable' => $plan->type === 'paid',

                'limits' => [

                    'analysis' => (int) $plan->analysis_limit,

                    'image' => (int) $plan->image_limit,

                    'panorama' => (int) $plan->panorama_limit,

                ],
            ]);

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'data' => [
                'plans' => $plans,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Current Subscription
    |--------------------------------------------------------------------------
    */

    public function current(Request $request)
    {
        $client = auth('client')->user();

        $lang = $this->language(
            $request,
            $client->locale
        );

        $subscription = $this->subscriptions
            ->activeSubscription($client->id);

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,

            'data' => [

                'has_active_subscription' => $subscription !== null,

                'subscription' => $subscription
                    ? $this->formatSubscription($subscription, $lang)
                    : null,

            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription History
    |--------------------------------------------------------------------------
    */

    public function history(Request $request)
    {
        $client = auth('client')->user();

        $lang = $this->language(
            $request,
            $client->locale
        );

        $subscriptions = $client->subscriptions()
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,

            'data' => [

                'items' => $subscriptions->getCollection()
                    ->map(fn (ClientSubscription $subscription) =>
                    $this->formatSubscription($subscription, $lang)
                    ),

                'meta' => [
                    'current_page' => $subscriptions->currentPage(),
                    'last_page' => $subscriptions->lastPage(),
                    'total' => $subscriptions->total(),
                    'per_page' => $subscriptions->perPage(),
                ],

            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Format Subscription
    |--------------------------------------------------------------------------
    */

    private function formatSubscription(
        ClientSubscription $subscription,
        string $lang
    ): array {

        $status = $subscription->status;

        if (
            $status === 'active'
            && $subscription->expires_at?->lte(now())
        ) {
            $status = 'expired';
        }

        $active = $subscription->isActive();

        $quotas = [];

        foreach (['analysis', 'image', 'panorama'] as $operation) {

            $limit = (int) $subscription->{$operation . '_limit'};

            $remaining = $active
                ? (int) $subscription->{$operation . '_remaining'}
                : 0;

            $quotas[$operation] = [
                'limit' => $limit,
                'remaining' => $remaining,
            ];
        }

        return [

            'id' => $subscription->id,

            'plan_id' => $subscription->subscription_plan_id,

            'title' => $subscription->{'plan_title_' . $lang},

            'type' => $subscription->type,

            'status' => $status,

            'is_active' => $active,

            'price_rial' => (int) $subscription->price_rial,

            'price_toman' => intdiv(
                (int) $subscription->price_rial,
                10
            ),

            'starts_at' => $subscription->starts_at?->toIso8601String(),

            'expires_at' => $subscription->expires_at?->toIso8601String(),

            'quotas' => $quotas,

        ];
    }

    private function language(
        Request $request,
        ?string $default = 'fa'
    ): string {

        $validated = $request->validate([
            'lang' => 'nullable|in:fa,en',
        ]);

        return $validated['lang']
            ?? ($default === 'en' ? 'en' : 'fa');
    }
}
