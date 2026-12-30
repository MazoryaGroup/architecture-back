<?php


namespace App\Services\Notifications;

use App\Models\AiDesignJob;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class DunaAiNotificationService
{
    public function __construct(
        private DunaNotificationService $notifications
    )
    {
    }

    public function queueCompleted(
        int $jobId
    ): Collection
    {

        $job = AiDesignJob::query()
            ->with('clientProject')
            ->where('status', 'completed')
            ->find($jobId);

        if (!$job) {
            return collect();
        }

        $eventCode = match ($job->type) {

            'analysis' => 'ai_analysis_completed',

            'image' => 'ai_image_completed',

            default => null,
        };

        if (!$eventCode) {
            return collect();
        }

        if (!$job->results()
            ->where('type', $job->type)
            ->exists()
        ) {
            return collect();
        }

        $project = $job->clientProject;

        if (!$project || !$project->client_id) {
            return collect();
        }

        return $this->notifications->queue(
            clientId: (int)$project->client_id,
            eventCode: $eventCode,
            reference: 'job:' . $job->id,
            context: [
                'job_id' => $job->id,
                'project_id' => $project->id,
            ]
        );
    }

    public function queueSafely(
        int $jobId
    ): Collection
    {

        try {

            return $this->queueCompleted($jobId);

        } catch (Throwable $exception) {

            Log::warning(
                'Duna AI notification could not be queued.',
                [
                    'job_id' => $jobId,
                    'exception_class' =>
                        get_class($exception),
                ]
            );

            return collect();
        }
    }
}
