<?php

namespace App\Observers;

use App\Filament\Services\ClientNotificationService;
use App\Models\ClientProject;

class ClientProjectObserver
{
    public function created(ClientProject $project): void
    {
        if ($project->status !== 'draft') {
            $this->notifyClient($project);
        }
    }

    public function updated(ClientProject $project): void
    {
        if ($project->wasChanged('status')) {
            $this->notifyClient($project);
        }
    }

    private function notifyClient(ClientProject $project): void
    {
        $statuses = [
            'draft' => [
                'پیش‌نویس',
                'Draft',
            ],

            'submitted' => [
                'ارسال‌شده',
                'Submitted',
            ],

            'in_progress' => [
                'در حال انجام',
                'In Progress',
            ],

            'review' => [
                'در حال بررسی',
                'Under Review',
            ],

            'completed' => [
                'تکمیل‌شده',
                'Completed',
            ],

            'cancelled' => [
                'لغوشده',
                'Cancelled',
            ],
        ];

        if (!isset($statuses[$project->status])) {
            return;
        }

        [$statusFa, $statusEn] = $statuses[$project->status];

        app(ClientNotificationService::class)->send(
            clientId: $project->client_id,

            type: 'project_status_updated',

            titleFa: 'تغییر وضعیت پروژه',
            titleEn: 'Project Status Updated',

            messageFa:
            "وضعیت پروژه «{$project->title}» به {$statusFa} تغییر کرد.",

            messageEn:
            "Your project \"{$project->title}\" is now {$statusEn}.",

            data: [
                'client_project_id' => $project->id,
                'status' => $project->status,
            ]
        );
    }
}
