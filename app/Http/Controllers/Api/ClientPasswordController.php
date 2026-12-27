<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClientPasswordController extends Controller
{
    public function forgot(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
        ]);

        Password::broker('clients')->sendResetLink([
            'email' => Str::lower(trim($data['email'])),
            'is_active' => true,
        ]);

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'If your account exists and is active, a reset link will be sent.',
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string|max:255',
            'email' => 'required|email',
            'password' => 'required|string|min:12|max:72|confirmed',
            'password_confirmation' => 'required|string',
        ]);

        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages([
                'password' => ['Password must not exceed 72 bytes.'],
            ]);
        }

        $data['email'] = Str::lower(trim($data['email']));

        $status = DB::transaction(function () use ($data) {

            $client = Client::where('email', $data['email'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$client) {
                return null;
            }

            return Password::broker('clients')->reset(
                array_merge($data, ['is_active' => true]),

                function (Client $client, string $password) {

                    $client->password = $password;

                    $client->token_version += 1;

                    $client->setRememberToken(Str::random(60));

                    $client->save();

                    event(new PasswordReset($client));
                }
            );
        });

        if ($status !== Password::PasswordReset) {
            return response()->json([
                'is_status' => false,
                'statusCode' => 422,
                'message' => 'Invalid or expired reset link.',
            ], 422);
        }

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Password reset successfully.',
        ]);
    }
}
