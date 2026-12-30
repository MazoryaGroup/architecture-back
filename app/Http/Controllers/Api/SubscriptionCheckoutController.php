<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionOrder;
use App\Services\Billing\SubscriptionOrderService;
use App\Services\Billing\SubscriptionPaymentService;
use Illuminate\Http\Request;

class SubscriptionCheckoutController extends Controller
{
    public function __construct(
        private SubscriptionOrderService $orders,
        private SubscriptionPaymentService $payments
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Create Order
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $request->validate([

            'referral_reward_id' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
            ],

            'plan_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'request_key' => [
                'required',
                'uuid',
            ],

        ]);

        $order = $this->orders->createOrder(

            (int) auth('client')->id(),

            (int) $data['plan_id'],

            $data['request_key'],

            isset($data['referral_reward_id'])
                ? (int) $data['referral_reward_id']
                : null
        );

        $statusCode = $order->wasRecentlyCreated
            ? 201
            : 200;

        return response()->json([

            'is_status' => true,

            'statusCode' => $statusCode,

            'data' => $this->serializeOrder(
                $order->loadMissing('payment')
            ),

        ], $statusCode);
    }

    /*
    |--------------------------------------------------------------------------
    | List Client Orders
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $orders = SubscriptionOrder::query()

            ->forClient((int) auth('client')->id())

            ->with('payment')

            ->latest('id')

            ->paginate(20);

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => [

                'items' => $orders->getCollection()
                    ->map(fn (SubscriptionOrder $order) =>
                    $this->serializeOrder($order)
                    ),

                'meta' => [

                    'current_page' => $orders->currentPage(),

                    'last_page' => $orders->lastPage(),

                    'total' => $orders->total(),

                    'per_page' => $orders->perPage(),

                ],

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Show Order
    |--------------------------------------------------------------------------
    */

    public function show(string $order)
    {
        $record = $this->orders->findOrder(

            (int) auth('client')->id(),

            $order

        );

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => $this->serializeOrder($record),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Start Gateway Payment
    |--------------------------------------------------------------------------
    */

    public function pay(string $order)
    {
        $result = $this->payments->startPayment(

            (int) auth('client')->id(),

            $order

        );

        $record = $result['order'];

        $record->setRelation(
            'payment',
            $result['payment']
        );

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => [

                'order' => $this->serializeOrder($record),

                'payment_url' => $result['payment_url'],

            ],

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Public Zarinpal Callback
    |--------------------------------------------------------------------------
    */

    public function callback(Request $request)
    {
        $data = $request->validate([

            'Authority' => [
                'required',
                'string',
                'regex:/^[AS][A-Za-z0-9]{35}$/',
            ],

            'Status' => [
                'required',
                'in:OK,NOK',
            ],

        ]);

        $result = $this->payments->handleCallback(

            $data['Authority'],

            $data['Status']

        );

        $order = $result['order'];

        /*
        |--------------------------------------------------------------------------
        | Redirect To Trusted Frontend
        |--------------------------------------------------------------------------
        */

        $frontendUrl = (string) config(
            'services.zarinpal.frontend_return_url'
        );

        $parts = parse_url($frontendUrl);

        if (

            filter_var($frontendUrl, FILTER_VALIDATE_URL)

            && is_array($parts)

            && in_array(
                $parts['scheme'] ?? '',
                ['http', 'https'],
                true
            )

            && !isset($parts['user'])
            && !isset($parts['pass'])

            && !isset($parts['query'])

            && ($parts['fragment'] ?? '') === '/dashboard/checkout'

            && (
                ($parts['scheme'] ?? '') === 'https'
                || app()->environment('local', 'testing')
            )

        ) {

            return redirect()->away(

                $frontendUrl

                . '?order_id='

                . rawurlencode($order->public_id),

                303,

                [
                    'Cache-Control' => 'no-store',
                    'Referrer-Policy' => 'no-referrer',
                ]

            );
        }

        // Safe fallback if the frontend is not configured.

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => [

                'order_id' => $order->public_id,

                'status' => $order->status,

                'subscription_activated' =>
                    $result['subscription_activated'],

            ],

        ])->header('Cache-Control', 'no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Serialize Order
    |--------------------------------------------------------------------------
    */

    private function serializeOrder(
        SubscriptionOrder $order
    ): array {

        $payment = $order->payment;

        return [

            'id' => $order->public_id,

            'plan_id' => $order->subscription_plan_id,

            'title_fa' => $order->plan_title_fa,

            'title_en' => $order->plan_title_en,

            'original_price_rial' =>
                (int) ($order->original_price_rial ?? $order->price_rial),

            'original_price_toman' => intdiv(
                (int) ($order->original_price_rial ?? $order->price_rial),
                10
            ),

            'discount_percent' => (int) $order->discount_percent,

            'discount_rial' => (int) $order->discount_rial,

            'discount_toman' => intdiv(
                (int) $order->discount_rial,
                10
            ),

            'referral_reward_id' => $order->referral_reward_id,

            'price_rial' => $order->price_rial,

            'price_toman' => $order->priceInToman(),

            'duration_days' => $order->duration_days,

            'status' => $order->status,

            'subscription_id' => $order->client_subscription_id,

            'replaces_subscription_id' =>
                $order->replaces_subscription_id,

            'carryover' => [

                'analysis' => (int) $order->carried_analysis,

                'image' => (int) $order->carried_image,

                'panorama' => (int) $order->carried_panorama,

            ],

            'limits' => [

                'analysis' => $order->analysis_limit,

                'image' => $order->image_limit,

                'panorama' => $order->panorama_limit,

            ],

            'payment' => $payment ? [

                'gateway' => $payment->gateway,

                'status' => $payment->status,

                'mode' => $payment->gateway_mode,

                'ref_id' => $payment->isVerified()
                    ? $payment->ref_id
                    : null,

                'verified_at' =>
                    $payment->verified_at?->toIso8601String(),

            ] : null,

            'expires_at' =>
                $order->expires_at?->toIso8601String(),

            'paid_at' =>
                $order->paid_at?->toIso8601String(),

            'created_at' =>
                $order->created_at?->toIso8601String(),

        ];
    }
}
