<?php

namespace App\Filament\Resources\ClientQuestionnaires\Pages;

use App\Filament\Resources\ClientQuestionnaires\ClientQuestionnaireResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditClientQuestionnaire extends EditRecord
{
    protected static string $resource = ClientQuestionnaireResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
