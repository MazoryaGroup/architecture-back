<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    protected function mutateFormDataBeforeFill(
        array $data
    ): array {

        $data['translations'] = $this->record
            ->translations()
            ->get()
            ->keyBy('locale')
            ->map(fn ($translation) => $translation->only([
                'title',
                'summary',
                'description',
                'location',
                'meta_title',
                'meta_description',
            ]))
            ->all();

        return $data;
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data
    ): Model {

        return DB::transaction(function () use ($record, $data) {

            $translations = $data['translations'] ?? [];

            unset($data['translations']);

            $record->update($data);

            ProjectResource::saveTranslations(
                $record,
                $translations
            );

            return $record;
        });
    }
}
