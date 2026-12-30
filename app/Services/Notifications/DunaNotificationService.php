<?php


namespace App\Services\Notifications;

use App\Models\Client;
use App\Models\ClientNotificationRule;
use App\Models\ClientNotificationDelivery;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DunaNotificationService
{
    public const EVENTS = [
        'welcome',
        'subscription_purchased',
        'subscription_changed',
        'subscription_expiring',
        'ai_analysis_completed',
        'ai_image_completed',
        'referral_rewarded',
        'consultation_confirmed',
    ];

    public function queue(
        int    $clientId,
        string $eventCode,
        string $reference,
        array  $context = []
    ): Collection
    {

        if (!in_array($eventCode, self::EVENTS, true)) {
            throw new InvalidArgumentException(
                'Unsupported notification event.'
            );
        }

        if (!preg_match(
            '/\A[A-Za-z0-9][A-Za-z0-9._:-]*\z/',
            $reference
        )) {
            throw new InvalidArgumentException(
                'Invalid notification reference.'
            );
        }

        $eventKey = $eventCode . ':' . $reference;

        if (strlen($eventKey) > 120) {
            throw new InvalidArgumentException(
                'Notification event key is too long.'
            );
        }

        return DB::transaction(function () use (
            $clientId,
            $eventCode,
            $eventKey,
            $context
        ) {

            $client = Client::query()
                ->findOrFail($clientId);

            if (!$client->is_active) {
                return collect();
            }

            $rule = ClientNotificationRule::query()
                ->where('event_code', $eventCode)
                ->first();

            if (!$rule) {
                return collect();
            }

            $locale = $client->locale === 'en'
                ? 'en'
                : 'fa';

            $channels = [
                'email' => $rule->email_enabled,
                'sms' => $rule->sms_enabled,
            ];

            $deliveries = collect();

            foreach ($channels as $channel => $enabled) {

                if (!$enabled) {
                    continue;
                }

                $delivery = ClientNotificationDelivery::query()
                    ->firstOrCreate(
                        [
                            'client_id' => $client->id,
                            'event_key' => $eventKey,
                            'channel' => $channel,
                        ],
                        [
                            'event_code' => $eventCode,
                            'locale' => $locale,
                            'status' => 'pending',
                            'context' => $context,
                            'attempts' => 0,
                            'available_at' => now(),
                        ]
                    );

                $deliveries->push($delivery);
            }

            return $deliveries;
        });
    }
}
