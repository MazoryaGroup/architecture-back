<?php


declare(strict_types=1);

namespace App\Services\AI;

use App\Models\ClientProject;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AiProjectMediaService
{
    private const DISK = 'project_files';

    private const MAX_FILE_BYTES = 10 * 1024 * 1024;

    private const MAX_TOTAL_BYTES = 25 * 1024 * 1024;

    private const LIMITS = [
        'property_photo' => 3,
        'design_reference' => 2,
    ];

    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function load(
        ClientProject $project,
        array         $snapshot
    ): array
    {

        if (
            !$project->exists
            || $project->status === 'cancelled'
            || (int)($snapshot['project']['id'] ?? 0)
            !== (int)$project->id
        ) {
            throw new RuntimeException(
                'Invalid project media snapshot.'
            );
        }

        $questionnaireId = $project->clientQuestionnaire()
            ->where('status', 'submitted')
            ->value('id');

        if (
            !$questionnaireId
            || (int)$questionnaireId !==
            (int)($snapshot['questionnaire']['response_id'] ?? 0)
        ) {
            throw new RuntimeException(
                'Invalid project questionnaire.'
            );
        }

        $files = $snapshot['files'] ?? [];

        if (!is_array($files) || !array_is_list($files)) {
            throw new RuntimeException(
                'Invalid project files snapshot.'
            );
        }

        $result = [
            'property_photos' => [],
            'design_references' => [],
        ];

        $seen = [];
        $totalBytes = 0;

        // عکس واقعی محیط در اولویت است.
        foreach (self::LIMITS as $category => $limit) {

            $group = $category === 'property_photo'
                ? 'property_photos'
                : 'design_references';

            foreach ($files as $item) {

                if (
                    !is_array($item)
                    || ($item['category'] ?? null) !== $category
                ) {
                    continue;
                }

                if (count($result[$group]) >= $limit) {
                    break;
                }

                $fileId = (int)($item['id'] ?? 0);

                if ($fileId < 1) {
                    throw new RuntimeException(
                        'Invalid media identifier.'
                    );
                }

                // فایل باید متعلق به همان پروژه باشد.
                $file = $project->projectFiles()
                    ->visibleToDesignTeam()
                    ->whereKey($fileId)
                    ->where('category', $category)
                    ->firstOrFail();

                $path = $file->path;

                if (
                    !is_string($path)
                    || $path === ''
                    || str_starts_with($path, '/')
                    || str_contains($path, '\\')
                    || preg_match(
                        '/(?:^|\/)\.\.?(?:\/|$)/',
                        $path
                    )
                    || preg_match('/[\x00-\x1F\x7F]/', $path)
                ) {
                    throw new RuntimeException(
                        'Invalid media path.'
                    );
                }

                if (
                    $file->size_bytes < 1
                    || $file->size_bytes > self::MAX_FILE_BYTES
                ) {
                    throw new RuntimeException(
                        'Invalid media file size.'
                    );
                }

                $stream = Storage::disk(self::DISK)
                    ->readStream($path);

                if (!is_resource($stream)) {
                    throw new RuntimeException(
                        'Cannot read project media.'
                    );
                }

                try {

                    $bytes = stream_get_contents(
                        $stream,
                        self::MAX_FILE_BYTES + 1
                    );

                } finally {

                    fclose($stream);

                }

                if (
                    !is_string($bytes)
                    || $bytes === ''
                    || strlen($bytes) > self::MAX_FILE_BYTES
                    || strlen($bytes) !== (int)$file->size_bytes
                    || strlen($bytes) !==
                    (int)($item['size_bytes'] ?? 0)
                ) {
                    throw new RuntimeException(
                        'Invalid media contents.'
                    );
                }

                $info = @getimagesizefromstring($bytes);

                if (
                    !$info
                    || !in_array(
                        $info['mime'] ?? null,
                        self::ALLOWED_MIMES,
                        true
                    )
                    || $info['mime'] !== $file->mime_type
                    || $info['mime'] !== ($item['mime_type'] ?? null)
                ) {
                    throw new RuntimeException(
                        'Unsupported media format.'
                    );
                }

                $hash = hash('sha256', $bytes);

                // ارسال نکردن تصاویر کاملاً تکراری
                if (isset($seen[$hash])) {
                    continue;
                }

                $totalBytes += strlen($bytes);

                if ($totalBytes > self::MAX_TOTAL_BYTES) {
                    throw new RuntimeException(
                        'Total media size exceeds limit.'
                    );
                }

                $seen[$hash] = true;

                $result[$group][] = [
                    'id' => $fileId,

                    'category' => $category,

                    'mime_type' => $info['mime'],

                    'width' => $info[0],

                    'height' => $info[1],

                    'sha256' => $hash,

                    'bytes' => $bytes,
                ];
            }
        }

        return $result;
    }
}
