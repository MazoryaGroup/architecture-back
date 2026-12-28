<?php

namespace App\Services\AI;

use App\Models\AiDesignJob;
use App\Models\AiDesignResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AiDesignStorage
{
    private const DISK = 'ai_designs';

    public function complete(
        int $jobId,
        array $image
    ): AiDesignResult {

        $job = AiDesignJob::findOrFail($jobId);

        if (
            $job->status !== 'processing'
            || !in_array($job->type, ['image', 'panorama'], true)
        ) {
            throw new RuntimeException(
                'Invalid design job status or type.'
            );
        }

        if (($image['provider'] ?? null) !== $job->provider) {
            throw new RuntimeException(
                'Image provider does not match job.'
            );
        }

        $bytes = $image['bytes'] ?? null;

        if (
            !is_string($bytes)
            || $bytes === ''
            || strlen($bytes) > 50 * 1024 * 1024
        ) {
            throw new RuntimeException(
                'Invalid generated image.'
            );
        }

        $info = @getimagesizefromstring($bytes);

        if (!$info) {
            throw new RuntimeException(
                'Unable to read generated image.'
            );
        }

        $mimeType = $info['mime'];

        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',

            default => throw new RuntimeException(
                'Unsupported image format.'
            ),
        };

        $folder = $job->type === 'panorama'
            ? 'panoramas'
            : 'images';

        $path = sprintf(
            'projects/%d/%s/%d-%s.%s',
            $job->client_project_id,
            $folder,
            $job->id,
            Str::uuid(),
            $extension
        );

        $storage = Storage::disk(self::DISK);

        try {

            if (!$storage->put($path, $bytes)) {
                throw new RuntimeException(
                    'Failed to save generated image.'
                );
            }

            return DB::transaction(function () use (
                $jobId,
                $job,
                $image,
                $path,
                $mimeType,
                $info,
                $bytes
            ) {

                $lockedJob = AiDesignJob::query()
                    ->lockForUpdate()
                    ->findOrFail($jobId);

                if (
                    $lockedJob->status !== 'processing'
                    || $lockedJob->type !== $job->type
                    || $lockedJob->provider !== $job->provider
                ) {
                    throw new RuntimeException(
                        'Design job is no longer processing.'
                    );
                }

                $result = $lockedJob->results()->create([

                    'type' => $lockedJob->type,

                    'title' => $lockedJob->type === 'panorama'
                        ? '360° Virtual Tour'
                        : 'AI Design Concept',

                    'disk' => self::DISK,
                    'file_path' => $path,
                    'mime_type' => $mimeType,

                    'width' => $info[0],
                    'height' => $info[1],
                    'size_bytes' => strlen($bytes),

                    'metadata' => [
                        'provider' => $lockedJob->provider,
                        'model' => $image['model']
                            ?? $lockedJob->model,
                        'quality' => $image['quality'] ?? null,
                        'request_id' => $image['request_id'] ?? null,
                    ],

                    'sort_order' => 0,
                ]);

                $lockedJob->update([

                    'status' => 'completed',

                    'model' => $image['model']
                        ?? $lockedJob->model,

                    'provider_job_id' => $image['provider_job_id']
                        ?? $lockedJob->provider_job_id,

                    'usage_data' => app(AiDesignUsageService::class)
                        ->completed(
                            $lockedJob->type,
                            $lockedJob->provider,
                            is_array($image['usage'] ?? null)
                                ? $image['usage']
                                : null
                        ),

                    'completed_at' => now(),

                    'error_code' => null,
                    'error_message' => null,
                ]);

                return $result;

            });

        } catch (Throwable $exception) {

            try {
                $storage->delete($path);
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }
    }
}
