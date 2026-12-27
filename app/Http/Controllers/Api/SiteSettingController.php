<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'lang' => 'sometimes|in:fa,en',
        ]);

        $locale = $data['lang'] ?? 'fa';

        $settings = SiteSetting::findOrFail(1);

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'message' => 'Site settings retrieved successfully.',

            'data' => [

                'phone' => $settings->phone,

                'email' => $settings->email,

                'whatsapp' => $settings->whatsapp,

                'address' => $locale === 'fa'
                    ? $settings->address_fa
                    : $settings->address_en,

                'map_url' => $settings->map_url,

                'social_media' => [

                    'instagram' => $settings->instagram_url,

                    'telegram' => $settings->telegram_url,

                    'linkedin' => $settings->linkedin_url,

                ],

            ],

        ]);
    }
}
