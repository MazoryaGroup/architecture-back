<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientNotification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ClientNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $client = $request->user('client');

        $locale = $this->getLocale($request);

        $perPage = min(
            max((int) $request->input('per_page', 15), 1),
            50
        );

        $query = $client->clientNotifications()
            ->orderByDesc('id');

        if ($request->boolean('unread_only')) {
            $query->unread();
        }

        $notifications = $query->paginate($perPage);

        return $this->success(
            'Notifications retrieved successfully.',
            [
                'items' => $notifications->getCollection()
                    ->map(fn ($notification) =>
                    $this->formatNotification(
                        $notification,
                        $locale
                    )
                    ),

                'unread_count' => $client
                    ->clientNotifications()
                    ->unread()
                    ->count(),

                'pagination' => [
                    'current_page' =>
                        $notifications->currentPage(),

                    'last_page' =>
                        $notifications->lastPage(),

                    'per_page' =>
                        $notifications->perPage(),

                    'total' =>
                        $notifications->total(),
                ],
            ]
        );
    }

    public function unreadCount(
        Request $request
    ): JsonResponse {

        $count = $request->user('client')
            ->clientNotifications()
            ->unread()
            ->count();

        return $this->success(
            'Unread notifications count.',
            [
                'unread_count' => $count,
            ]
        );
    }

    public function markAsRead(
        Request $request,
        int $id
    ): JsonResponse {

        $client = $request->user('client');

        $notification = $client
            ->clientNotifications()
            ->find($id);

        if (!$notification) {

            return response()->json([
                'is_status' => false,
                'statusCode' => 404,
                'message' => 'Notification not found.',
            ], 404);
        }

        $client->clientNotifications()
            ->whereKey($id)
            ->unread()
            ->update([
                'read_at' => now(),
            ]);

        $notification->refresh();

        return $this->success(
            'Notification marked as read.',
            [
                'notification' => $this->formatNotification(
                    $notification,
                    $this->getLocale($request)
                ),

                'unread_count' => $client
                    ->clientNotifications()
                    ->unread()
                    ->count(),
            ]
        );
    }

    public function markAllAsRead(
        Request $request
    ): JsonResponse {

        $client = $request->user('client');

        $updated = $client
            ->clientNotifications()
            ->unread()
            ->update([
                'read_at' => now(),
            ]);

        return $this->success(
            'All existing notifications marked as read.',
            [
                'updated_count' => $updated,

                'unread_count' => $client
                    ->clientNotifications()
                    ->unread()
                    ->count(),
            ]
        );
    }

    private function formatNotification(
        ClientNotification $notification,
        string $locale
    ): array {

        return [
            'id' => $notification->id,

            'type' => $notification->type,

            'title' => $locale === 'en'
                ? $notification->title_en
                : $notification->title_fa,

            'message' => $locale === 'en'
                ? $notification->message_en
                : $notification->message_fa,

            'data' => (object) ($notification->data ?? []),

            'is_read' => $notification->isRead(),

            'read_at' =>
                $notification->read_at?->toIso8601String(),

            'created_at' =>
                $notification->created_at?->toIso8601String(),
        ];
    }

    private function getLocale(Request $request): string
    {
        $locale = $request->input(
            'lang',
            $request->user('client')->locale
        );

        return $locale === 'en' ? 'en' : 'fa';
    }

    private function success(
        string $message,
        array $data
    ): JsonResponse {

        return response()->json([
            'is_status' => true,
            'statusCode' => 200,
            'message' => $message,
            'data' => $data,
        ], 200);
    }
}
