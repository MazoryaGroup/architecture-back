<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Models\ClientProject;
use App\Models\ClientProjectFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class QuestionnaireAnalyzer
{
    public function buildSnapshot(ClientProject $project): array
    {
        if (!$project->exists || $project->status === 'cancelled') {
            throw ValidationException::withMessages([
                'project' => ['A valid project is required.'],
            ]);
        }

        $response = $project->clientQuestionnaire()
            ->with('questionnaire')
            ->first();

        if (!$response || $response->status !== 'submitted') {
            throw ValidationException::withMessages([
                'questionnaire' => [
                    'Submit the questionnaire before starting AI design.',
                ],
            ]);
        }

        $template = $response->questionnaire;

        if (
            !$template ||
            !is_array($template->sections) ||
            !is_array($response->answers)
        ) {
            throw new RuntimeException(
                'Questionnaire definition or answers are unavailable.'
            );
        }

        $normalized = $this->normalizeSections(
            $template->sections,
            $response->answers
        );

        /*
        |--------------------------------------------------------------------------
        | Project Files
        |--------------------------------------------------------------------------
        */

        $files = $project->projectFiles()
            ->visibleToDesignTeam()
            ->whereIn('category', [
                'property_photo',
                'floor_plan',
                'design_reference',
            ])
            ->orderBy('id')
            ->get()
            ->map(fn (ClientProjectFile $file) => [
                'id' => (int) $file->id,
                'category' => $file->category,
                'question_key' => $file->question_key,
                'mime_type' => $file->getRawOriginal('mime_type'),
                'size_bytes' => $file->size_bytes,
            ])
            ->values()
            ->all();

        /*
        |--------------------------------------------------------------------------
        | Missing Information
        |--------------------------------------------------------------------------
        */

        $warnings = $normalized['warnings'];
        $categories = array_column($files, 'category');
        $answers = $response->answers;

        $hasReferenceLink = is_string($response->reference_url)
            && trim($response->reference_url) !== '';

        if (
            ($answers['design_reference'] ?? null) === 'upload'
            && !in_array('design_reference', $categories, true)
        ) {
            $warnings[] = 'design_reference_image_missing';
        }

        if (
            ($answers['design_reference'] ?? null) === 'link'
            && !$hasReferenceLink
        ) {
            $warnings[] = 'design_reference_link_missing';
        }

        if (
            in_array(
                $answers['floor_plan'] ?? null,
                ['measured', 'unmeasured', 'sketch'],
                true
            )
            && !in_array('floor_plan', $categories, true)
        ) {
            $warnings[] = 'floor_plan_not_uploaded';
        }

        if (
            in_array(
                $answers['current_photos'] ?? null,
                ['all', 'some'],
                true
            )
            && !in_array('property_photo', $categories, true)
        ) {
            $warnings[] = 'property_photos_not_uploaded';
        }

        /*
        |--------------------------------------------------------------------------
        | Final AI Snapshot
        |--------------------------------------------------------------------------
        */

        return [
            'schema_version' => 1,

            'project' => [
                'id' => (int) $project->id,
                'service_id' => $project->service_id,
                'title' => $project->title,
                'description' => $project->description,
            ],

            'questionnaire' => [
                'response_id' => (int) $response->id,
                'template_id' => (int) $template->id,
                'slug' => $template->slug,
                'version' => (int) $template->version,
                'submitted_at' => $response->submitted_at
                    ?->toIso8601String(),
            ],

            'total_questions' => $normalized['total_questions'],
            'required_questions' => $normalized['required_questions'],
            'answered_questions' => $normalized['answered_questions'],

            'sections' => $normalized['sections'],
            'files' => $files,

            'reference_link_provided' => $hasReferenceLink,
            'media_analyzed' => false,

            'warnings' => array_values(
                array_unique($warnings)
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Questions And Answers
    |--------------------------------------------------------------------------
    */

    public function normalizeSections(
        array $sections,
        array $answers
    ): array {

        if ($sections === [] || !array_is_list($sections)) {
            throw new RuntimeException(
                'Invalid questionnaire sections.'
            );
        }

        $seen = [];
        $seenSections = [];
        $normalized = [];
        $errors = [];

        $total = 0;
        $requiredCount = 0;
        $answered = 0;

        foreach ($sections as $section) {

            if (!is_array($section)) {
                throw new RuntimeException(
                    'Invalid questionnaire section.'
                );
            }

            $sectionKey = $section['key'] ?? null;
            $questions = $section['questions'] ?? null;

            if (
                !is_string($sectionKey) ||
                $sectionKey === '' ||
                isset($seenSections[$sectionKey]) ||
                !is_array($questions) ||
                $questions === [] ||
                !array_is_list($questions)
            ) {
                throw new RuntimeException(
                    'Invalid questionnaire section.'
                );
            }

            $seenSections[$sectionKey] = true;

            $items = [];

            foreach ($questions as $question) {

                if (!is_array($question)) {
                    throw new RuntimeException(
                        'Invalid questionnaire question.'
                    );
                }

                $key = $question['key'] ?? null;
                $type = $question['type'] ?? null;
                $required = $question['required'] ?? null;
                $limit = $question['max_choices'] ?? null;

                if (
                    !is_string($key) ||
                    !preg_match('/^[a-zA-Z0-9_-]+$/D', $key) ||
                    isset($seen[$key]) ||
                    !in_array($type, ['single', 'multiple'], true) ||
                    !is_bool($required) ||
                    (
                        $limit !== null &&
                        (!is_int($limit) || $limit < 1)
                    ) ||
                    (
                        $type === 'single' &&
                        $limit !== null &&
                        $limit !== 1
                    )
                ) {
                    throw new RuntimeException(
                        'Invalid questionnaire question.'
                    );
                }

                $seen[$key] = true;

                $total++;

                if ($required) {
                    $requiredCount++;
                }

                $options = $this->options(
                    $question['options'] ?? null
                );

                $value = $answers[$key] ?? null;

                $selected = [];
                $error = null;

                $missing = $value === null
                    || $value === ''
                    || $value === [];

                /*
                |--------------------------------------------------------------------------
                | Required Answer
                |--------------------------------------------------------------------------
                */

                if ($missing) {

                    if ($required) {
                        $error = 'A required answer is missing.';
                    }

                } elseif ($type === 'single') {

                    if (
                        !is_string($value) ||
                        !array_key_exists($value, $options)
                    ) {
                        $error = 'The selected answer is invalid.';
                    } else {
                        $selected = [$options[$value]];
                    }

                } else {

                    if (
                        !is_array($value) ||
                        !array_is_list($value)
                    ) {
                        $error = 'Multiple selection must be a list.';
                    } else {

                        $picked = [];

                        foreach ($value as $choice) {

                            if (
                                !is_string($choice) ||
                                !array_key_exists($choice, $options) ||
                                isset($picked[$choice])
                            ) {
                                $error = 'Invalid or duplicate option.';
                                break;
                            }

                            $picked[$choice] = true;
                            $selected[] = $options[$choice];
                        }

                        if (
                            $limit !== null &&
                            count($value) > $limit
                        ) {
                            $error = 'Too many options selected.';
                        }
                    }
                }

                if ($error !== null) {
                    $errors['answers.' . $key] = [$error];
                    $selected = [];
                }

                if ($selected !== []) {
                    $answered++;
                }

                $items[] = [
                    'key' => $key,
                    'type' => $type,
                    'required' => $required,

                    'question' => $this->localizedLabel(
                        $question['label'] ?? null
                    ),

                    'selected' => $selected,
                ];
            }

            $normalized[] = [
                'key' => $sectionKey,

                'title' => $this->localizedLabel(
                    $section['title'] ?? null
                ),

                'questions' => $items,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $warnings = array_diff_key($answers, $seen) !== []
            ? ['unknown_answer_keys_ignored']
            : [];

        return [
            'total_questions' => $total,
            'required_questions' => $requiredCount,
            'answered_questions' => $answered,
            'sections' => $normalized,
            'warnings' => $warnings,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Options
    |--------------------------------------------------------------------------
    */

    private function options(mixed $raw): array
    {
        if (
            !is_array($raw) ||
            $raw === [] ||
            !array_is_list($raw)
        ) {
            throw new RuntimeException(
                'Invalid questionnaire options.'
            );
        }

        $options = [];

        foreach ($raw as $option) {

            $value = is_array($option)
                ? ($option['value'] ?? null)
                : null;

            if (
                !is_string($value) ||
                $value === '' ||
                array_key_exists($value, $options)
            ) {
                throw new RuntimeException(
                    'Invalid or duplicate questionnaire option.'
                );
            }

            $options[$value] = [
                'value' => $value,

                'label' => $this->localizedLabel(
                    $option['label'] ?? null
                ),
            ];
        }

        return $options;
    }

    /*
    |--------------------------------------------------------------------------
    | Localized Labels
    |--------------------------------------------------------------------------
    */

    private function localizedLabel(mixed $label): array
    {
        if (is_string($label) && trim($label) !== '') {
            return [
                'fa' => trim($label),
                'en' => trim($label),
            ];
        }

        $fa = is_array($label)
        && is_string($label['fa'] ?? null)
            ? trim($label['fa'])
            : '';

        $en = is_array($label)
        && is_string($label['en'] ?? null)
            ? trim($label['en'])
            : '';

        if ($fa === '' && $en === '') {
            throw new RuntimeException(
                'Questionnaire label is missing.'
            );
        }

        return [
            'fa' => $fa !== '' ? $fa : $en,
            'en' => $en !== '' ? $en : $fa,
        ];
    }
}
