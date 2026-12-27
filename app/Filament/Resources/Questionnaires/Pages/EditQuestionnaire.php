<?php

namespace App\Filament\Resources\Questionnaires\Pages;

use App\Filament\Resources\Questionnaires\QuestionnaireResource;
use App\Models\Questionnaire;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditQuestionnaire extends EditRecord
{
    protected static string $resource =
        QuestionnaireResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {
        return DB::transaction(function () use ($record, $data) {

            $questionnaire = Questionnaire::query()
                ->lockForUpdate()
                ->findOrFail($record->getKey());

            abort_unless(
                QuestionnaireResource::canEdit($questionnaire),
                403,
                'This questionnaire cannot be edited.'
            );

            $sections = array_values($data['sections']);

            $sectionKeys = [];
            $questionKeys = [];

            foreach ($sections as &$section) {

                if (in_array($section['key'], $sectionKeys, true)) {
                    throw ValidationException::withMessages([
                        'data.sections' => 'Duplicate section key.',
                    ]);
                }

                $sectionKeys[] = $section['key'];

                $section['questions'] = array_values(
                    $section['questions']
                );

                foreach ($section['questions'] as &$question) {

                    if (in_array($question['key'], $questionKeys, true)) {
                        throw ValidationException::withMessages([
                            'data.sections' =>
                                'Duplicate question key: ' . $question['key'],
                        ]);
                    }

                    $questionKeys[] = $question['key'];

                    $question['options'] = array_values(
                        $question['options']
                    );

                    $optionKeys = array_column(
                        $question['options'],
                        'value'
                    );

                    if (count($optionKeys) !== count(array_unique($optionKeys))) {
                        throw ValidationException::withMessages([
                            'data.sections' =>
                                'Duplicate option keys in: ' . $question['key'],
                        ]);
                    }

                    $question['max_choices'] =
                        $question['type'] === 'single'
                            ? 1
                            : (filled($question['max_choices'] ?? null)
                            ? (int) $question['max_choices']
                            : null);

                    if (
                        $question['max_choices'] !== null &&
                        $question['max_choices'] > count($question['options'])
                    ) {
                        throw ValidationException::withMessages([
                            'data.sections' =>
                                'Invalid maximum choices for: ' . $question['key'],
                        ]);
                    }
                }

                unset($question);
            }

            unset($section);

            $questionnaire->update([
                'title_fa' => $data['title_fa'],
                'title_en' => $data['title_en'],
                'sections' => $sections,
            ]);

            return $questionnaire;
        });
    }
}
