<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientProjectFile;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ClientProjectFileController extends Controller
{
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const QUESTION_CATEGORIES = [
        'current_photos' => 'property_photo',
        'floor_plan' => 'floor_plan',
        'design_reference' => 'design_reference',
    ];

    public function index(Request $request, int $id): JsonResponse
    {
        $project = $request->user('client')
            ->clientProjects()
            ->find($id);

        if (!$project) {
            return $this->error('Project not found.', 404);
        }

        return $this->success(
            'Files retrieved successfully.',
            $project->projectFiles()
                ->latest('id')
                ->get()
                ->map(fn ($file) => $this->formatFile($file))
        );
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|min:1|max:25600',
            'category' => 'required|in:property_photo,floor_plan,design_reference,document,other',
            'question_key' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'is_status' => false,
                'statusCode' => 422,
                'message' => 'Invalid file information.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $uploadedFile = $request->file('file');

        $mime = $uploadedFile->getMimeType();

        $size = (int) $uploadedFile->getSize();

        $category = $data['category'];

        $allowedMimes = match ($category) {

            'property_photo', 'design_reference' => [
                'image/jpeg',
                'image/png',
                'image/webp',
            ],

            'floor_plan' => [
                'application/pdf',
                'image/jpeg',
                'image/png',
            ],

            'document' => [
                'application/pdf',
            ],

            default => array_keys(self::MIME_EXTENSIONS),
        };

        if (!in_array($mime, $allowedMimes, true)) {
            return $this->error('Unsupported file type.', 422);
        }

        $maxSize = in_array(
            $category,
            ['property_photo', 'design_reference'],
            true
        ) ? 10 * 1024 * 1024 : 25 * 1024 * 1024;

        if ($size < 1 || $size > $maxSize) {
            return $this->error('Invalid file size.', 422);
        }

        $path = null;

        try {

            return DB::transaction(function () use (
                $request,
                $id,
                $data,
                $uploadedFile,
                $mime,
                $size,
                &$path
            ) {

                $project = $request->user('client')
                    ->clientProjects()
                    ->lockForUpdate()
                    ->find($id);

                if (!$project) {
                    return $this->error('Project not found.', 404);
                }

                if (!in_array($project->status, ['draft', 'submitted'], true)) {
                    return $this->error(
                        'Files cannot be uploaded for this project.',
                        409
                    );
                }

                $questionKey = $data['question_key'] ?? null;

                if ($questionKey !== null) {

                    $submission = $project->clientQuestionnaire()
                        ->with('questionnaire')
                        ->first();

                    if (!$submission || $submission->status !== 'draft') {
                        return $this->error(
                            'An editable questionnaire is required.',
                            409
                        );
                    }

                    if (
                        (self::QUESTION_CATEGORIES[$questionKey] ?? null)
                        !== $data['category']
                    ) {
                        return $this->error(
                            'Invalid question or file category.',
                            422
                        );
                    }

                    $questionExists = collect(
                        $submission->questionnaire->sections
                    )->flatMap(
                        fn (array $section) => $section['questions']
                    )->contains('key', $questionKey);

                    if (!$questionExists) {
                        return $this->error('Unknown question.', 422);
                    }
                }

                if ($project->projectFiles()->count() >= 50) {
                    return $this->error('File limit reached.', 422);
                }

                $totalSize = $project->projectFiles()
                    ->sum('size_bytes');

                if ($totalSize + $size > 250 * 1024 * 1024) {
                    return $this->error('Storage limit reached.', 422);
                }

                $extension = self::MIME_EXTENSIONS[$mime];

                $filename = Str::uuid() . '.' . $extension;

                $path = $project->id . '/' . $filename;

                $stored = Storage::disk('project_files')
                    ->putFileAs(
                        (string) $project->id,
                        $uploadedFile,
                        $filename
                    );

                if ($stored === false) {
                    throw new \RuntimeException('File storage failed.');
                }

                $originalName = basename(str_replace(
                    '\\',
                    '/',
                    $uploadedFile->getClientOriginalName()
                ));

                $originalName = pathinfo(
                    $originalName,
                    PATHINFO_FILENAME
                );

                $originalName = preg_replace(
                    '/[\x00-\x1F\x7F]/u',
                    '',
                    $originalName
                ) ?? '';

                $originalName = trim($originalName, ". ");

                $originalName = Str::limit(
                        $originalName ?: 'file',
                        80,
                        ''
                    ) . '.' . $extension;

                $file = new ClientProjectFile([
                    'category' => $data['category'],
                    'description' => $data['description'] ?? null,
                    'question_key' => $questionKey,
                ]);

                $file->forceFill([
                    'original_name' => $originalName,
                    'path' => $path,
                    'mime_type' => $mime,
                    'size_bytes' => $size,
                ]);

                $project->projectFiles()->save($file);

                return $this->success(
                    'File uploaded successfully.',
                    $this->formatFile($file),
                    201
                );

            });

        } catch (\Throwable $exception) {

            report($exception);

            if ($path !== null) {

                try {

                    if (!ClientProjectFile::where('path', $path)->exists()) {
                        Storage::disk('project_files')->delete($path);
                    }

                } catch (\Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            return $this->error('File upload failed.', 500);
        }
    }

    public function download(Request $request, int $id, int $file)
    {
        $project = $request->user('client')
            ->clientProjects()
            ->find($id);

        if (!$project) {
            return $this->error('Project not found.', 404);
        }

        $record = $project->projectFiles()->find($file);

        if (!$record) {
            return $this->error('File not found.', 404);
        }

        $disk = Storage::disk('project_files');

        if (!$disk->exists($record->path)) {
            return $this->error('File not found.', 404);
        }

        return $disk->download(
            $record->path,
            $record->original_name,
            [
                'Content-Type' => 'application/octet-stream',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function destroy(
        Request $request,
        int $id,
        int $file
    ): JsonResponse {

        $path = DB::transaction(function () use (
            $request,
            $id,
            $file
        ) {

            $project = $request->user('client')
                ->clientProjects()
                ->lockForUpdate()
                ->find($id);

            if (!$project) {
                return $this->error('Project not found.', 404);
            }

            $record = $project->projectFiles()
                ->lockForUpdate()
                ->find($file);

            if (!$record) {
                return $this->error('File not found.', 404);
            }

            if (!in_array($project->status, ['draft', 'submitted'], true)) {
                return $this->error('File cannot be deleted.', 409);
            }

            if ($record->question_key !== null) {

                $submission = $project->clientQuestionnaire()->first();

                if ($submission?->status === 'submitted') {
                    return $this->error(
                        'Submitted questionnaire attachments cannot be deleted.',
                        409
                    );
                }
            }

            $path = $record->path;

            $record->delete();

            return $path;
        });

        if ($path instanceof JsonResponse) {
            return $path;
        }

        try {

            $deleted = Storage::disk('project_files')->delete($path);

            if (!$deleted) {
                throw new \RuntimeException(
                    'Private storage cleanup failed: ' . $path
                );
            }

        } catch (\Throwable $exception) {

            report($exception);

            return $this->error(
                'File access removed, but storage cleanup failed.',
                500
            );
        }

        return $this->success('File deleted successfully.');
    }

    private function formatFile(ClientProjectFile $file): array
    {
        return [
            'id' => $file->id,
            'client_project_id' => $file->client_project_id,
            'category' => $file->category,
            'question_key' => $file->question_key,
            'original_name' => $file->original_name,
            'mime_type' => $file->mime_type,
            'size_bytes' => $file->size_bytes,
            'description' => $file->description,
            'created_at' => $file->created_at?->toIso8601String(),
        ];
    }

    private function success(
        string $message,
        mixed $data = null,
        int $status = 200
    ): JsonResponse {

        return response()->json([
            'is_status' => true,
            'statusCode' => $status,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    private function error(
        string $message,
        int $status
    ): JsonResponse {

        return response()->json([
            'is_status' => false,
            'statusCode' => $status,
            'message' => $message,
        ], $status);
    }
}
