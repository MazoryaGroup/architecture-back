<?php

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Resources\Services\ServiceResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditService extends EditRecord
{
    protected static string $resource = ServiceResource::class;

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
                'features',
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

            ServiceResource::saveTranslations(
                $record,
                $translations
            );

            return $record;
        });
    }
}
