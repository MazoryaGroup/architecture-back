<?php

namespace App\Filament\Services;

use App\Models\ClientNotification;

class ClientNotificationService
{
    public function send(
        int $clientId,
        string $type,
        string $titleFa,
        string $titleEn,
        string $messageFa,
        string $messageEn,
        array $data = []
    ): ClientNotification {

        $notification = new ClientNotification([
            'type' => $type,
            'title_fa' => $titleFa,
            'title_en' => $titleEn,
            'message_fa' => $messageFa,
            'message_en' => $messageEn,
            'data' => $data,
        ]);

        $notification->client_id = $clientId;

        $notification->save();

        return $notification;
    }
}
