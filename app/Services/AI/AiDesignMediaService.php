<?php

namespace App\Services\AI;

use App\Models\AiDesignResult;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiDesignMediaService
{
    public function response(
        AiDesignResult $result
    ): StreamedResponse {

        $job = $result->job;

        abort_unless(
            $job
            && $job->status === 'completed'
            && in_array($result->type, [
                'image',
                'panorama',
            ], true)
            && $job->type === $result->type
            && $result->disk === 'ai_designs',
            404
        );

        $extension = match ($result->mime_type) {

            'image/jpeg' => 'jpg',

            'image/png' => 'png',

            'image/webp' => 'webp',

            default => abort(404),
        };

        $folder = $result->type === 'panorama'
            ? 'panoramas'
            : 'images';

        $path = $result->file_path;

        $pattern = sprintf(
            '~\Aprojects/%d/%s/%d-[a-f0-9-]{36}\.%s\z~',
            $job->client_project_id,
            $folder,
            $job->id,
            $extension
        );

        abort_unless(
            is_string($path)
            && preg_match($pattern, $path),
            404
        );

        $storage = Storage::disk('ai_designs');

        abort_unless(
            $storage->exists($path),
            404
        );

        $filename = $result->type
            . '-'
            . $result->id
            . '.'
            . $extension;

        return $storage->response(
            $path,
            $filename,
            [
                'Content-Type' => $result->mime_type,

                'Cache-Control' =>
                    'private, no-store, max-age=0',

                'X-Content-Type-Options' =>
                    'nosniff',
            ],
            'inline'
        );
    }
}
