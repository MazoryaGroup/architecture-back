<?php

namespace App\Filament\Resources\Blogs\Pages;

use App\Filament\Resources\Blogs\BlogResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditBlog extends EditRecord
{
    protected static string $resource = BlogResource::class;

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
                'content',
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
            unset($data['user_id']);

            $record->update($data);

            BlogResource::saveTranslations(
                $record,
                $translations
            );

            return $record;
        });
    }
}
