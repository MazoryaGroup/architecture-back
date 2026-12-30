<?php

namespace App\Observers;

use App\Filament\Services\ClientNotificationService;
use App\Models\Consultation;
use App\Services\Notifications\DunaNotificationService;

class ConsultationObserver
{
    public function created(Consultation $consultation): void
    {
        if ($consultation->status !== 'pending') {
            $this->notifyStatus($consultation);
        }
    }

    public function updated(Consultation $consultation): void
    {
        if ($consultation->wasChanged('status')) {

            $this->notifyStatus($consultation);

            return;
        }

        if ($consultation->status !== 'confirmed') {
            return;
        }

        if ($consultation->wasChanged('scheduled_at')) {

            $this->send(
                $consultation,
                'consultation_rescheduled',
                'تغییر زمان مشاوره',
                'Consultation Rescheduled'
            );

        } elseif ($consultation->wasChanged([
            'duration_minutes',
            'meeting_type',
            'meeting_details',
        ])) {

            $this->send(
                $consultation,
                'consultation_updated',
                'به‌روزرسانی اطلاعات مشاوره',
                'Consultation Updated'
            );
        }
    }

    private function notifyStatus(
        Consultation $consultation
    ): void {

        $titles = [

            'pending' => [
                'درخواست مشاوره در انتظار بررسی است',
                'Consultation Pending',
            ],

            'confirmed' => [
                'وقت مشاوره شما تأیید شد',
                'Consultation Confirmed',
            ],

            'completed' => [
                'جلسه مشاوره تکمیل شد',
                'Consultation Completed',
            ],

            'cancelled' => [
                'جلسه مشاوره لغو شد',
                'Consultation Cancelled',
            ],

            'rejected' => [
                'درخواست مشاوره تأیید نشد',
                'Consultation Rejected',
            ],
        ];

        if (!isset($titles[$consultation->status])) {
            return;
        }

        [$titleFa, $titleEn] =
            $titles[$consultation->status];

        $this->send(
            $consultation,
            'consultation_' . $consultation->status,
            $titleFa,
            $titleEn
        );
        if ($consultation->status === 'confirmed') {

            app(DunaNotificationService::class)->queue(
                clientId: $consultation->client_id,
                eventCode: 'consultation_confirmed',
                reference: 'consultation:' . $consultation->id,
                context: [
                    'consultation_id' => $consultation->id,
                    'client_project_id' =>
                        $consultation->client_project_id,
                ]
            );
        }

    }

    private function send(
        Consultation $consultation,
        string $type,
        string $titleFa,
        string $titleEn
    ): void {

        app(ClientNotificationService::class)->send(
            clientId: $consultation->client_id,

            type: $type,

            titleFa: $titleFa,
            titleEn: $titleEn,

            messageFa:
            'برای مشاهده جزئیات درخواست «' .
            $consultation->subject .
            '» به بخش مشاوره‌ها مراجعه کنید.',

            messageEn:
            'Visit your consultations to view details for "' .
            $consultation->subject . '".',

            data: [
                'consultation_id' => $consultation->id,

                'client_project_id' =>
                    $consultation->client_project_id,

                'status' => $consultation->status,

                'scheduled_at' =>
                    $consultation->scheduled_at?->toIso8601String(),
            ]
        );
    }
}
