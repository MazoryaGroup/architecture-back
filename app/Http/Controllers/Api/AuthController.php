<?php


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Exceptions\JWTException;
use App\Services\Billing\SubscriptionService;
use Illuminate\Support\Facades\DB;
use App\Services\Billing\ReferralService;
use App\Services\Notifications\DunaNotificationService;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        if (is_string($request->email)) {
            $request->merge([
                'email' => Str::lower(trim($request->email)),
            ]);
        }

        $data = $request->validate([

            'name' => 'required|string|max:255',

            'email' => 'required|email|max:255|unique:clients,email',

            'phone' => 'nullable|string|max:20',

            'password' => 'required|string|min:8|max:72|confirmed',

            'locale' => 'nullable|in:fa,en',

            'referral_code' => 'nullable|string|max:16',

        ]);

        $client = DB::transaction(function () use ($data) {

            $client = new Client([

                'name' => $data['name'],

                'email' => $data['email'],

                'phone' => $data['phone'] ?? null,

                'password' => $data['password'],

                'locale' => $data['locale'] ?? 'fa',

            ]);

            $client->is_active = true;

            $client->last_login_at = now();

            $client->save();

            /*
            |--------------------------------------------------------------------------
            | Register Referral
            |--------------------------------------------------------------------------
            */

            app(ReferralService::class)->recordRegistration(
                $client,
                $data['referral_code'] ?? null
            );

            /*
            |--------------------------------------------------------------------------
            | Grant Free Trial Subscription
            |--------------------------------------------------------------------------
            */

            app(SubscriptionService::class)
                ->grantTrial($client->id);
            app(DunaNotificationService::class)->queue(
                clientId: $client->id,
                eventCode: 'welcome',
                reference: 'registration'
            );

            return $client;

        });

        $token = auth('client')->login($client);

        return $this->tokenResponse(
            $token,
            $client,
            'Registration successful.',
            201
        );
    }

    public function login(Request $request)
    {
        if (is_string($request->email)) {
            $request->merge([
                'email' => Str::lower(trim($request->email)),
            ]);
        }

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials['is_active'] = true;

        $token = auth('client')->attempt($credentials);

        if (!$token) {
            return response()->json([
                'is_status' => false,
                'statusCode' => 401,
                'message' => 'Invalid credentials or inactive account.',
            ], 401);
        }

        $client = auth('client')->user();

        $client->last_login_at = now();
        $client->save();

        return $this->tokenResponse(
            $token,
            $client,
            'Login successful.'
        );
    }

    public function me()
    {
        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Client information retrieved.',
            'data' => auth('client')->user(),
        ]);
    }

    public function logout()
    {
        auth('client')->logout();

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Logout successful.',
        ]);
    }

    protected function tokenResponse(
        string $token,
        Client $client,
        string $message,
        int    $status = 200
    )
    {
        return response()->json([
            'is_status' => true,
            'statusCode' => $status,
            'message' => $message,

            'data' => [
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => auth('client')
                        ->factory()
                        ->getTTL() * 60,

                'client' => $client,
            ],
        ], $status);
    }
    public function refresh(Request $request)
    {
        $oldToken = $request->bearerToken();

        if (!$oldToken) {
            return response()->json([
                'is_status' => false,
                'statusCode' => 401,
                'message' => 'Token is required.',
            ], 401);
        }

        try {
            $guard = auth('client');

            $token = $guard->setToken($oldToken)->refresh();

            $client = $guard->setToken($token)->user();

            if (!$client instanceof Client || !$client->is_active) {

                $guard->invalidate();

                return response()->json([
                    'is_status' => false,
                    'statusCode' => 403,
                    'message' => 'Account is inactive.',
                ], 403);
            }
            $version = $guard->payload()->get('token_version');

            if ((int) $version !== (int) $client->token_version) {

                $guard->invalidate();

                return response()->json([
                    'is_status' => false,
                    'statusCode' => 401,
                    'message' => 'Session expired. Please login again.',
                ], 401);
            }

            return $this->tokenResponse(
                $token,
                $client,
                'Token refreshed successfully.'
            );

        } catch (JWTException $e) {

            return response()->json([
                'is_status' => false,
                'statusCode' => 401,
                'message' => 'Invalid or expired refresh period.',
            ], 401);
        }
    }
}
