<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([

            'name' => 'required|string|max:255',

            'email' => 'required|email|max:255',

            'phone' => 'nullable|string|max:20',

            'subject' => 'nullable|string|max:255',

            'message' => 'required|string|min:5|max:5000',

            'locale' => 'sometimes|in:fa,en',

        ]);

        $data['locale'] = $data['locale'] ?? 'fa';

        ContactMessage::create($data);

        return response()->json([

            'is_status' => true,

            'statusCode' => 201,

            'message' => $data['locale'] === 'fa'
                ? 'پیام شما با موفقیت ارسال شد.'
                : 'Your message has been sent successfully.',

        ], 201);
    }
}
