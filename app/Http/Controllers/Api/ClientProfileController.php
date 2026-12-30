<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ClientProfileController extends Controller
{
    // دریافت پروفایل مشتری
    public function show(Request $request)
    {
        $client = $request->user('client');

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Profile retrieved successfully.',
            'data' => $client,
        ]);
    }

    // ویرایش پروفایل مشتری
    public function update(Request $request)
    {
        $client = $request->user('client');

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
            'locale' => 'sometimes|required|in:fa,en',
        ]);

        // در صورت تغییر شماره تماس، تأیید قبلی حذف شود
        if (
            array_key_exists('phone', $data) &&
            $client->phone !== $data['phone']
        ) {
            $client->phone_verified_at = null;
        }

        $client->fill($data);
        $client->save();

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Profile updated successfully.',
            'data' => $client->fresh(),
        ]);
    }
    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => [
                'required',
                'string',
                'min:8',
                'max:72',
                'confirmed',
                'different:current_password',
            ],
        ]);

        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages([
                'password' => ['Password must not exceed 72 bytes.'],
            ]);
        }

        $clientId = $request->user('client')->id;

        DB::transaction(function () use ($clientId, $data) {

            $client = Client::query()
                ->lockForUpdate()
                ->findOrFail($clientId);

            if (!Hash::check(
                $data['current_password'],
                $client->password
            )) {
                throw ValidationException::withMessages([
                    'current_password' => [
                        'Current password is incorrect.'
                    ],
                ]);
            }

            $client->password = $data['password'];

            $client->token_version += 1;

            $client->save();
        });

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => 'Password changed successfully. Please login again.',
        ]);
    }
}
