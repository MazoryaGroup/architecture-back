<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientReferral;
use App\Models\ClientReferralReward;
use App\Models\ReferralMilestone;
use App\Models\ReferralSetting;
use App\Services\Billing\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ClientReferralController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $client = $request->user('client');

        $settings = ReferralSetting::current();

        $code = $client->referralCode()->first();

        $counts = $client->sentReferrals()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $qualified = (int) ($counts['qualified'] ?? 0);

        $rewarded = (int) ($counts['rewarded'] ?? 0);

        $successful = $qualified + $rewarded;

        /*
        |--------------------------------------------------------------------------
        | Previously Earned Milestone Rewards
        |--------------------------------------------------------------------------
        */

        $claims = $client->referralRewards()
            ->with('milestone')
            ->orderBy('required_referrals')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Available Milestones
        |--------------------------------------------------------------------------
        */

        $rules = ReferralMilestone::query()

            ->where('is_active', true)

            ->whereNotIn(
                'id',
                $claims->pluck('referral_milestone_id')->all()
            )

            ->whereNotIn(
                'required_referrals',
                $claims->pluck('required_referrals')->all()
            )

            ->orderBy('required_referrals')

            ->get();

        /*
        |--------------------------------------------------------------------------
        | Combine Upcoming and Earned Milestones
        |--------------------------------------------------------------------------
        */

        $milestones = $claims->map(
            fn (ClientReferralReward $reward) =>
                $this->serializeMilestone(
                    $reward->milestone,
                    $reward
                )
        )->concat(

            $rules->map(
                fn (ReferralMilestone $milestone) =>
                    $this->serializeMilestone($milestone)
            )

        )->sortBy('required_referrals')->values();

        /*
        |--------------------------------------------------------------------------
        | Credit Reward Totals
        |--------------------------------------------------------------------------
        */

        $quotaTotals = static function ($items): array {

            return [
                'analysis' => (int) $items->sum('analysis_reward'),
                'image' => (int) $items->sum('image_reward'),
                'panorama' => (int) $items->sum('panorama_reward'),
            ];

        };

        $pendingRewards = $quotaTotals(
            $claims->where('quota_status', 'pending')
        );

        $earnedRewards = $quotaTotals(
            $claims->where('quota_status', 'granted')
        );

        // Preserve previously granted legacy referral credits.
        $legacyRewards = $this->rewardTotals(
            $client->id,
            'rewarded'
        );

        foreach ($earnedRewards as $operation => $total) {

            $earnedRewards[$operation] =
                $total + $legacyRewards[$operation];
        }

        /*
        |--------------------------------------------------------------------------
        | Available Subscription Discounts
        |--------------------------------------------------------------------------
        */

        $discounts = $milestones

            ->filter(fn (array $item) =>
                $item['discount_status'] === 'available'
            )

            ->map(fn (array $item) => [

                'reward_id' => $item['reward_id'],

                'title_fa' => $item['title_fa'],

                'title_en' => $item['title_en'],

                'discount_percent' => $item['discount_percent'],

            ])->values();

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => [

                'is_active' => (bool) $settings->is_active,

                'code' => $code?->code,

                // Deprecated: individual referrals no longer grant rewards.
                'rewards' => [
                    'analysis' => 0,
                    'image' => 0,
                    'panorama' => 0,
                ],

                'statistics' => [

                    'total' => (int) $counts->sum(),

                    'pending' => (int) ($counts['pending'] ?? 0),

                    'qualified' => $qualified,

                    'rewarded' => $rewarded,

                    'successful' => $successful,

                    'skipped' => (int) ($counts['skipped'] ?? 0),

                ],

                'milestones' => $milestones,

                'pending_rewards' => $pendingRewards,

                'earned_rewards' => $earnedRewards,

                'available_discounts' => $discounts,

            ],

        ])->header('Cache-Control', 'private, no-store');
    }

    private function serializeMilestone(
        ReferralMilestone $milestone,
        ?ClientReferralReward $reward = null
    ): array {

        // Use the earned reward snapshot instead of current prize values.
        $source = $reward ?? $milestone;

        return [

            'id' => (int) $milestone->id,

            'title_fa' => $milestone->title_fa,

            'title_en' => $milestone->title_en,

            'is_active' => (bool) $milestone->is_active,

            'required_referrals' =>
                (int) $source->required_referrals,

            'rewards' => [

                'analysis' => (int) $source->analysis_reward,

                'image' => (int) $source->image_reward,

                'panorama' => (int) $source->panorama_reward,

            ],

            'discount_percent' =>
                (int) $source->discount_percent,

            'reward_id' => $reward
                ? (int) $reward->id
                : null,

            'quota_status' => $reward?->quota_status,

            'discount_status' => $reward?->discount_status,

            'earned_at' => $reward?->created_at?->toIso8601String(),

            'quota_granted_at' =>
                $reward?->quota_granted_at?->toIso8601String(),

            'discount_redeemed_at' =>
                $reward?->discount_redeemed_at?->toIso8601String(),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Personal Referral Code
    |--------------------------------------------------------------------------
    */

    public function createCode(
        Request $request,
        ReferralService $service
    ): JsonResponse {

        if (!ReferralSetting::current()->is_active) {

            throw ValidationException::withMessages([
                'referral' => [
                    'Referral program is currently unavailable.',
                ],
            ]);
        }

        $code = $service->getOrCreateCode(
            (int) $request->user('client')->id
        );

        $status = $code->wasRecentlyCreated ? 201 : 200;

        return response()->json([

            'is_status' => true,

            'statusCode' => $status,

            'data' => [
                'code' => $code->code,
            ],

        ], $status)->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Referral History
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'page' => 'sometimes|integer|min:1|max:100000',
        ]);

        $client = $request->user('client');

        $referrals = $client->sentReferrals()

            ->latest('id')

            ->paginate(20);

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => [

                'items' => $referrals->getCollection()
                    ->map(fn (ClientReferral $referral) => [

                        'id' => $referral->id,

                        'status' => $referral->status,

                        'rewards' => [
                            'analysis' => $referral->analysis_reward,
                            'image' => $referral->image_reward,
                            'panorama' => $referral->panorama_reward,
                        ],

                        'registered_at' =>
                            $referral->created_at?->toIso8601String(),

                        'qualified_at' =>
                            $referral->qualified_at?->toIso8601String(),

                        'rewarded_at' =>
                            $referral->rewarded_at?->toIso8601String(),

                    ])->values(),

                'meta' => [

                    'current_page' => $referrals->currentPage(),

                    'last_page' => $referrals->lastPage(),

                    'total' => $referrals->total(),

                    'per_page' => $referrals->perPage(),

                ],

            ],

        ])->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Reward Totals
    |--------------------------------------------------------------------------
    */

    private function rewardTotals(
        int $clientId,
        string $status
    ): array {

        $totals = ClientReferral::query()
            ->where('referrer_client_id', $clientId)
            ->where('status', $status)
            ->selectRaw('
                COALESCE(SUM(analysis_reward), 0) as analysis,
                COALESCE(SUM(image_reward), 0) as image,
                COALESCE(SUM(panorama_reward), 0) as panorama
            ')
            ->first();

        return [
            'analysis' => (int) $totals->analysis,
            'image' => (int) $totals->image,
            'panorama' => (int) $totals->panorama,
        ];
    }
}
