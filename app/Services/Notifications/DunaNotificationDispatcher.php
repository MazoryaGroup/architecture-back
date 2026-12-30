<?php


namespace App\Services\Notifications;

use App\Mail\DunaNotificationMail;
use App\Models\Client;
use App\Models\ClientNotificationRule;
use App\Models\ClientNotificationDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Throwable;
use App\Models\ClientSubscription;
use App\Models\Consultation;

class DunaNotificationDispatcher
{
    public function __construct(
        private DunaSmsService $smsService
    )
    {
    }

    public function dispatch(int $deliveryId): ?string
    {
        if (
            DB::transactionLevel() > 0
            && (
                config('duna_notifications.email.mode') === 'live'
                || config('duna_notifications.sms.mode') === 'live'
            )
        ) {
            throw new LogicException(
                'Live delivery requires a committed transaction.'
            );
        }

        $delivery = DB::transaction(function () use (
            $deliveryId
        ) {

            $delivery = ClientNotificationDelivery::query()
                ->lockForUpdate()
                ->find($deliveryId);

            if (!$delivery || $delivery->status !== 'pending') {
                return null;
            }

            if (
                $delivery->available_at
                && $delivery->available_at->isFuture()
            ) {
                return null;
            }

            $delivery->forceFill([
                'status' => 'processing',
                'attempts' => $delivery->attempts + 1,
                'claimed_at' => now(),
            ])->save();

            return $delivery;
        });

        if (!$delivery) {
            return null;
        }

        try {

            $result = $this->deliver($delivery);

        } catch (Throwable $exception) {

            $result = $this->result(
                'uncertain',
                'dispatch_exception'
            );
        }

        $updated = ClientNotificationDelivery::query()
            ->whereKey($delivery->id)
            ->where('status', 'processing')
            ->where('attempts', $delivery->attempts)
            ->update([
                'status' => $result['status'],
                'provider_message_id' =>
                    $result['provider_message_id'],
                'error_code' => $result['error_code'],
                'completed_at' => now(),
            ]);

        return $updated === 1
            ? $result['status']
            : null;
    }

    private function deliver(
        ClientNotificationDelivery $delivery
    ): array
    {

        $client = Client::query()
            ->find($delivery->client_id);

        if (!$client || !$client->is_active) {
            return $this->result(
                'skipped',
                'client_inactive'
            );
        }

        $rule = ClientNotificationRule::query()
            ->where('event_code', $delivery->event_code)
            ->first();

        if (!$rule) {
            return $this->result(
                'skipped',
                'missing_rule'
            );
        }
        if (
            $delivery->event_code === 'subscription_expiring'
            && !$this->isCurrentSubscriptionReminder(
                $client,
                $delivery
            )
        ) {

            return $this->result(
                'skipped',
                'stale_subscription_reminder'
            );
        }
        if (
            $delivery->event_code === 'consultation_confirmed'
            && !Consultation::query()
                ->whereKey(
                    data_get($delivery->context, 'consultation_id')
                )
                ->where('client_id', $client->id)
                ->where('status', 'confirmed')
                ->exists()
        ) {

            return $this->result(
                'skipped',
                'stale_consultation_confirmation'
            );
        }

        return match ($delivery->channel) {

            'email' => $rule->email_enabled
                ? $this->sendEmail($client, $delivery)
                : $this->result('skipped', 'email_disabled'),

            'sms' => $rule->sms_enabled
                ? $this->sendSms($client, $delivery, $rule)
                : $this->result('skipped', 'sms_disabled'),

            default => $this->result(
                'failed',
                'invalid_channel'
            ),
        };
    }

    private function sendEmail(
        Client                     $client,
        ClientNotificationDelivery $delivery
    ): array
    {

        $mode = config('duna_notifications.email.mode');

        if ($mode === 'disabled') {
            return $this->result(
                'skipped',
                'email_disabled'
            );
        }

        if (!in_array($mode, ['live', 'simulated'], true)) {
            return $this->result(
                'failed',
                'invalid_email_mode'
            );
        }

        if (!filter_var(
            $client->email,
            FILTER_VALIDATE_EMAIL
        )) {
            return $this->result(
                'skipped',
                'invalid_email'
            );
        }

        try {

            $mail = new DunaNotificationMail(
                $delivery->event_code,
                $delivery->locale,
                (string)$client->name,
                config('duna_notifications.dashboard_url')
                    ?: null
            );

            if ($mode === 'simulated') {

                $mail->render();

                return $this->result('simulated');
            }

        } catch (Throwable $exception) {

            return $this->result(
                'failed',
                'email_template_error'
            );
        }

        $mailer = config('duna_notifications.email.mailer');

        if (
            !is_string($mailer)
            || config("mail.mailers.{$mailer}.transport")
            !== 'smtp'
        ) {
            return $this->result(
                'failed',
                'invalid_smtp_mailer'
            );
        }

        try {

            $sent = Mail::mailer($mailer)
                ->to($client->email)
                ->send($mail);

            return $sent
                ? $this->result('accepted')
                : $this->result(
                    'skipped',
                    'email_not_sent'
                );

        } catch (Throwable $exception) {

            return $this->result(
                'uncertain',
                'email_transport_error'
            );
        }
    }

    private function sendSms(
        Client                     $client,
        ClientNotificationDelivery $delivery,
        ClientNotificationRule     $rule
    ): array
    {

        $templateId = $delivery->locale === 'en'
            ? $rule->sms_template_id_en
            : $rule->sms_template_id_fa;

        return $this->smsService->sendTemplate(
            (string)$client->phone,
            (int)$templateId,
            [
                'Name' => (string)$client->name,
            ]
        );
    }

    public function markStaleClaims(
        int $minutes = 15
    ): int
    {

        return ClientNotificationDelivery::query()
            ->where('status', 'processing')
            ->whereNotNull('claimed_at')
            ->where(
                'claimed_at',
                '<=',
                now()->subMinutes(max(15, $minutes))
            )
            ->update([
                'status' => 'uncertain',
                'error_code' => 'stale_processing',
                'completed_at' => now(),
            ]);
    }

    private function result(
        string  $status,
        ?string $errorCode = null
    ): array
    {

        return [
            'status' => $status,
            'provider_message_id' => null,
            'error_code' => $errorCode,
        ];
    }
    private function isCurrentSubscriptionReminder(
        Client $client,
        ClientNotificationDelivery $delivery
    ): bool {

        $subscriptionId = data_get(
            $delivery->context,
            'subscription_id'
        );

        $expiryTimestamp = data_get(
            $delivery->context,
            'expires_at_timestamp'
        );

        if (
            !is_int($subscriptionId)
            || $subscriptionId <= 0
            || !is_int($expiryTimestamp)
        ) {
            return false;
        }

        $subscription = ClientSubscription::query()
            ->forClient($client->id)
            ->active()
            ->find($subscriptionId);

        return $subscription !== null
            && $subscription->expires_at !== null
            && $subscription->expires_at->getTimestamp()
            === $expiryTimestamp;
    }
}
