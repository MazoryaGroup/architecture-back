<?php

namespace App\Filament\Services;

use App\Models\Questionnaire;
use DomainException;
use Illuminate\Support\Facades\DB;

class QuestionnaireVersionService
{
    public function publish(Questionnaire $record): Questionnaire
    {
        return DB::transaction(function () use ($record) {

            $versions = Questionnaire::query()
                ->where('slug', $record->slug)
                ->orderBy('version')
                ->lockForUpdate()
                ->get();

            $current = $versions->firstWhere('id', $record->id);

            if (
                !$current ||
                $current->status !== 'draft' ||
                $current->published_at !== null
            ) {
                throw new DomainException(
                    'Only unpublished draft questionnaires can be published.'
                );
            }

            if ($current->id !== $versions->last()->id) {
                throw new DomainException(
                    'Only the latest version can be published.'
                );
            }

            $this->validateQuestionnaire($current);

            foreach ($versions as $version) {

                if ($version->status === 'published') {

                    $version->forceFill([
                        'status' => 'archived',
                    ])->save();

                }
            }

            $current->forceFill([
                'status' => 'published',
                'published_at' => now(),
            ])->save();

            return $current;

        }, 3);
    }

    public function createNewVersion(
        Questionnaire $record
    ): Questionnaire {

        return DB::transaction(function () use ($record) {

            $versions = Questionnaire::query()
                ->where('slug', $record->slug)
                ->orderBy('version')
                ->lockForUpdate()
                ->get();

            $current = $versions->firstWhere('id', $record->id);

            if (
                !$current ||
                !in_array(
                    $current->status,
                    ['published', 'archived'],
                    true
                )
            ) {
                throw new DomainException(
                    'New versions must be based on a published or archived version.'
                );
            }

            if ($versions->contains('status', 'draft')) {
                throw new DomainException(
                    'A draft version already exists.'
                );
            }

            if ($current->id !== $versions->last()->id) {
                throw new DomainException(
                    'Use the latest questionnaire version.'
                );
            }

            return Questionnaire::create([
                'slug' => $current->slug,
                'title_fa' => $current->title_fa,
                'title_en' => $current->title_en,
                'version' => $versions->max('version') + 1,
                'sections' => $current->sections,
            ]);

        }, 3);
    }

    public function archive(Questionnaire $record): void
    {
        DB::transaction(function () use ($record) {

            $versions = Questionnaire::query()
                ->where('slug', $record->slug)
                ->orderBy('version')
                ->lockForUpdate()
                ->get();

            $current = $versions->firstWhere('id', $record->id);

            if (!$current || $current->status !== 'published') {
                throw new DomainException(
                    'Only published questionnaires can be archived.'
                );
            }

            $current->forceFill([
                'status' => 'archived',
            ])->save();

        }, 3);
    }

    private function validateQuestionnaire(
        Questionnaire $record
    ): void {

        if (
            blank($record->title_fa) ||
            blank($record->title_en) ||
            empty($record->sections)
        ) {
            throw new DomainException(
                'Questionnaire title and sections are required.'
            );
        }

        $sectionKeys = [];
        $questionKeys = [];

        foreach ($record->sections as $section) {

            $sectionKey = $section['key'] ?? '';

            if (
                blank($sectionKey) ||
                in_array($sectionKey, $sectionKeys, true) ||
                blank(data_get($section, 'title.fa')) ||
                blank(data_get($section, 'title.en')) ||
                empty($section['questions'])
            ) {
                throw new DomainException(
                    'A section is incomplete or has a duplicate key.'
                );
            }

            $sectionKeys[] = $sectionKey;

            foreach ($section['questions'] as $question) {

                $key = $question['key'] ?? '';
                $type = $question['type'] ?? null;
                $options = $question['options'] ?? [];
                $max = $question['max_choices'] ?? null;

                if (
                    blank($key) ||
                    in_array($key, $questionKeys, true) ||
                    !in_array($type, ['single', 'multiple'], true) ||
                    blank(data_get($question, 'label.fa')) ||
                    blank(data_get($question, 'label.en')) ||
                    !is_bool($question['required'] ?? null) ||
                    count($options) < 2
                ) {
                    throw new DomainException(
                        'Invalid question: ' . $key
                    );
                }

                $questionKeys[] = $key;

                if (
                    ($type === 'single' && $max !== 1) ||
                    ($max !== null &&
                        (!is_int($max) || $max < 1 || $max > count($options)))
                ) {
                    throw new DomainException(
                        'Invalid selection limit: ' . $key
                    );
                }

                $optionKeys = [];

                foreach ($options as $option) {

                    $value = $option['value'] ?? '';

                    if (
                        blank($value) ||
                        in_array($value, $optionKeys, true) ||
                        blank(data_get($option, 'label.fa')) ||
                        blank(data_get($option, 'label.en'))
                    ) {
                        throw new DomainException(
                            'Invalid or duplicate option in: ' . $key
                        );
                    }

                    $optionKeys[] = $value;
                }
            }
        }
    }
}
