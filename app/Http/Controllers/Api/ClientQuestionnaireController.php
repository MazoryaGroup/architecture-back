<?php

namespace App\Http\Controllers\Api;

use App\Filament\Resources\ClientQuestionnaire;
use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ClientQuestionnaireController extends Controller
{
    public function show(Request $request, int $id): JsonResponse
    {
        $client = $request->user('client');

        $project = $client->clientProjects()->find($id);

        if (!$project) {
            return $this->error('Project not found.', 404);
        }

        $submission = $project->clientQuestionnaire()
            ->with('questionnaire')
            ->first();

        $questionnaire = $submission
            ? $submission->questionnaire
            : Questionnaire::published()
                ->where('slug', 'home-design')
                ->orderByDesc('version')
                ->first();

        if (!$questionnaire) {
            return $this->error(
                'No published questionnaire available.',
                404
            );
        }

        return $this->success(
            'Questionnaire retrieved successfully.',
            $this->formatData($questionnaire, $submission)
        );
    }

    public function start(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {

            $client = $request->user('client');

            $project = $client->clientProjects()
                ->lockForUpdate()
                ->find($id);

            if (!$project) {
                return $this->error('Project not found.', 404);
            }

            $submission = $project->clientQuestionnaire()
                ->with('questionnaire')
                ->first();

            if ($submission) {
                return $this->success(
                    'Questionnaire already started.',
                    $this->formatData(
                        $submission->questionnaire,
                        $submission
                    )
                );
            }

            if (!in_array($project->status, ['draft', 'submitted'], true)) {
                return $this->error(
                    'Questionnaire cannot be started for this project.',
                    409
                );
            }

            $questionnaire = Questionnaire::published()
                ->where('slug', 'home-design')
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            if (!$questionnaire) {
                return $this->error(
                    'No published questionnaire available.',
                    404
                );
            }

            $submission = new ClientQuestionnaire([
                'answers' => [],
                'current_step' => 1,
            ]);

            $submission->clientProject()->associate($project);
            $submission->questionnaire()->associate($questionnaire);
            $submission->save();

            return $this->success(
                'Questionnaire started successfully.',
                $this->formatData($questionnaire, $submission),
                201
            );

        }, 3);
    }

    private function formatData(
        Questionnaire $questionnaire,
        ?ClientQuestionnaire $submission
    ): array {

        return [
            'questionnaire' => [
                'id' => $questionnaire->id,
                'version' => $questionnaire->version,
                'title_fa' => $questionnaire->title_fa,
                'title_en' => $questionnaire->title_en,
                'total_steps' => count($questionnaire->sections),
                'sections' => $questionnaire->sections,
            ],

            'submission' => $submission
                ? $this->formatSubmission($questionnaire, $submission)
                : null,
        ];
    }

    private function success(
        string $message,
        array $data,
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
    public function saveStep(
        Request $request,
        int $id,
        int $step
    ): JsonResponse {

        $answers = $request->input('answers');

        if (!is_array($answers)) {
            return $this->error('Answers must be an object.', 422);
        }

        $hasReferenceUrl = array_key_exists(
            'reference_url',
            $request->all()
        );

        $referenceUrl = $request->input('reference_url');

        if ($hasReferenceUrl) {

            $validator = Validator::make(
                ['reference_url' => $referenceUrl],
                [
                    'reference_url' =>
                        'nullable|string|max:2048|url:http,https',
                ]
            );

            if ($validator->fails()) {
                return $this->validationError([
                    'reference_url' => 'Invalid reference URL.',
                ]);
            }
        }

        return $this->mutateSubmission(
            $request,
            $id,
            function (
                ClientQuestionnaire $submission,
                Questionnaire $questionnaire
            ) use (
                $answers,
                $step,
                $hasReferenceUrl,
                $referenceUrl
            ) {

                $sections = array_values($questionnaire->sections);

                if ($step < 1 || $step > count($sections)) {
                    return $this->error('Invalid step number.', 422);
                }

                $questions = collect(
                    $sections[$step - 1]['questions']
                )->keyBy('key');

                $storedAnswers = $submission->answers ?? [];

                $errors = [];

                foreach ($answers as $key => $answer) {

                    $question = $questions->get($key);

                    if (!$question) {
                        $errors[$key] =
                            'This question does not belong to this step.';

                        continue;
                    }

                    $error = $this->answerError($question, $answer);

                    if ($error !== null) {
                        $errors[$key] = $error;
                        continue;
                    }

                    if ($answer === null || $answer === []) {
                        unset($storedAnswers[$key]);
                    } else {
                        $storedAnswers[$key] = $answer;
                    }
                }

                if (!empty($errors)) {
                    return $this->validationError($errors);
                }

                $savedReferenceUrl = $submission->reference_url;

                if ($hasReferenceUrl && !$questions->has('design_reference')) {

                    return $this->validationError([
                        'reference_url' =>
                            'Reference URL does not belong to this step.',
                    ]);
                }

                if ($questions->has('design_reference')) {

                    if (
                        ($storedAnswers['design_reference'] ?? null)
                        === 'link'
                    ) {

                        if ($hasReferenceUrl) {
                            $savedReferenceUrl = $referenceUrl;
                        }

                    } else {

                        if ($hasReferenceUrl && $referenceUrl !== null) {

                            return $this->validationError([
                                'reference_url' =>
                                    'Select the link option first.',
                            ]);
                        }

                        $savedReferenceUrl = null;
                    }
                }

                $progress = $this->calculateProgress(
                    $questionnaire,
                    $storedAnswers
                );

                $submission->update([
                    'answers' => $storedAnswers,
                    'reference_url' => $savedReferenceUrl,
                    'current_step' => $progress['next_step'],
                ]);

                return $this->success(
                    'Answers saved successfully.',
                    [
                        'submission' => $this->formatSubmission(
                            $questionnaire,
                            $submission
                        ),
                    ]
                );
            }
        );
    }
    public function submit(Request $request, int $id): JsonResponse
    {
        return $this->mutateSubmission(
            $request,
            $id,
            function (
                ClientQuestionnaire $submission,
                Questionnaire $questionnaire
            ) {

                $answers = $submission->answers ?? [];

                $errors = [];
                $questions = [];

                foreach ($questionnaire->sections as $section) {

                    foreach ($section['questions'] as $question) {

                        $questions[$question['key']] = $question;

                        $key = $question['key'];

                        $answer = $answers[$key] ?? null;

                        if (
                            $question['required'] &&
                            ($answer === null || $answer === [])
                        ) {
                            $errors[$key] = 'This question is required.';

                            continue;
                        }

                        $error = $this->answerError($question, $answer);

                        if ($error !== null) {
                            $errors[$key] = $error;
                        }
                    }
                }

                foreach ($answers as $key => $answer) {

                    if (!isset($questions[$key])) {
                        $errors[$key] = 'Unknown question.';
                    }
                }$reference = $answers['design_reference'] ?? null;

                if ($reference === 'link') {

                    $validator = Validator::make(
                        ['reference_url' => $submission->reference_url],
                        [
                            'reference_url' =>
                                'required|string|max:2048|url:http,https',
                        ]
                    );

                    if ($validator->fails()) {

                        $errors['reference_url'] =
                            'A valid reference URL is required.';
                    }
                }

                if ($reference === 'upload') {

                    $files = $submission->clientProject
                        ->projectFiles()
                        ->where('question_key', 'design_reference')
                        ->where('category', 'design_reference')
                        ->get();

                    $hasFile = $files->contains(
                        fn ($file) => Storage::disk('project_files')
                            ->exists($file->path)
                    );

                    if (!$hasFile) {

                        $errors['design_reference'] =
                            'Please upload at least one reference image.';
                    }
                }

                if (!empty($errors)) {
                    return $this->validationError($errors);
                }

                $submission->forceFill([
                    'status' => 'submitted',
                    'submitted_at' => now(),
                    'current_step' => count($questionnaire->sections),
                ])->save();

                return $this->success(
                    'Questionnaire submitted successfully.',
                    [
                        'submission' => $this->formatSubmission(
                            $questionnaire,
                            $submission
                        ),
                    ]
                );
            },
            true
        );
    }
    private function mutateSubmission(
        Request $request,
        int $id,
        \Closure $callback,
        bool $submitting = false
    ): JsonResponse {

        return DB::transaction(function () use (
            $request,
            $id,
            $callback,
            $submitting
        ) {

            $client = $request->user('client');

            $project = $client->clientProjects()
                ->lockForUpdate()
                ->find($id);

            if (!$project) {
                return $this->error('Project not found.', 404);
            }

            $submission = $project->clientQuestionnaire()
                ->with('questionnaire')
                ->lockForUpdate()
                ->first();

            if (!$submission) {
                return $this->error(
                    'Please start the questionnaire first.',
                    409
                );
            }

            if ($submission->status === 'submitted') {

                if ($submitting) {
                    return $this->success(
                        'Questionnaire already submitted.',
                        [
                            'submission' => $this->formatSubmission(
                                $submission->questionnaire,
                                $submission
                            ),
                        ]
                    );
                }

                return $this->error(
                    'Submitted questionnaires cannot be edited.',
                    409
                );
            }

            if (
                $submission->status !== 'draft' ||
                !in_array($project->status, ['draft', 'submitted'], true)
            ) {
                return $this->error(
                    'Questionnaire cannot be modified.',
                    409
                );
            }

            return $callback(
                $submission,
                $submission->questionnaire
            );

        }, 3);
    }
    private function answerError(
        array $question,
        mixed $answer
    ): ?string {

        if ($answer === null) {
            return null;
        }

        $allowed = array_column(
            $question['options'],
            'value'
        );

        if ($question['type'] === 'single') {

            if (
                !is_string($answer) ||
                !in_array($answer, $allowed, true)
            ) {
                return 'Invalid option.';
            }

            return null;
        }

        if ($question['type'] !== 'multiple') {
            return 'Unsupported question type.';
        }

        if (!is_array($answer) || !array_is_list($answer)) {
            return 'Answer must be an array of selected options.';
        }

        foreach ($answer as $value) {

            if (
                !is_string($value) ||
                !in_array($value, $allowed, true)
            ) {
                return 'Invalid selected option.';
            }
        }

        if (count($answer) !== count(array_unique($answer))) {
            return 'Duplicate options are not allowed.';
        }

        $max = $question['max_choices'] ?? null;

        if ($max !== null && count($answer) > $max) {
            return "Maximum {$max} options are allowed.";
        }

        return null;
    }
    private function calculateProgress(
        Questionnaire $questionnaire,
        array $answers
    ): array {

        $totalRequired = 0;
        $answeredRequired = 0;

        $completedSteps = [];
        $nextStep = null;

        foreach ($questionnaire->sections as $index => $section) {

            $step = $index + 1;
            $stepCompleted = true;

            foreach ($section['questions'] as $question) {

                if (!$question['required']) {
                    continue;
                }

                $totalRequired++;

                $answer = $answers[$question['key']] ?? null;

                if (
                    $answer !== null &&
                    $answer !== [] &&
                    $this->answerError($question, $answer) === null
                ) {

                    $answeredRequired++;

                } else {

                    $stepCompleted = false;

                }
            }

            if ($stepCompleted) {

                $completedSteps[] = $step;

            } elseif ($nextStep === null) {

                $nextStep = $step;

            }
        }

        return [
            'total_required' => $totalRequired,
            'answered_required' => $answeredRequired,

            'progress_percent' => $totalRequired > 0
                ? (int) floor(($answeredRequired / $totalRequired) * 100)
                : 100,

            'completed_steps' => $completedSteps,

            'next_step' => $nextStep ?? count($questionnaire->sections),
        ];
    }
    private function formatSubmission(
        Questionnaire $questionnaire,
        ClientQuestionnaire $submission
    ): array {

        return [
            'id' => $submission->id,

            'reference_url' => $submission->reference_url,

            'client_project_id' => $submission->client_project_id,

            'questionnaire_id' => $submission->questionnaire_id,

            'status' => $submission->status,

            'current_step' => $submission->current_step,

            'answers' => (object) $submission->answers,

            'attachments' => $this->formatAttachments($submission),

            'progress' => $this->calculateProgress(
                $questionnaire,
                $submission->answers ?? []
            ),

            'submitted_at' => $submission->submitted_at
                ?->toIso8601String(),
        ];
    }
    private function validationError(array $errors): JsonResponse
    {
        return response()->json([
            'is_status' => false,
            'statusCode' => 422,
            'message' => 'Some answers are invalid or incomplete.',
            'errors' => $errors,
        ], 422);
    }
    private function formatAttachments(
        ClientQuestionnaire $submission
    ): object {

        $files = $submission->clientProject
            ->projectFiles()
            ->whereNotNull('question_key')
            ->orderBy('id')
            ->get();

        return (object) $files
            ->groupBy('question_key')
            ->map(fn ($items) => $items->map(fn ($file) => [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'category' => $file->category,
                'mime_type' => $file->mime_type,
                'size_bytes' => $file->size_bytes,
                'download_path' =>
                    '/api/v1/client/projects/' .
                    $submission->client_project_id .
                    '/files/' . $file->id . '/download',
            ])->values()->all())
            ->all();
    }
}
