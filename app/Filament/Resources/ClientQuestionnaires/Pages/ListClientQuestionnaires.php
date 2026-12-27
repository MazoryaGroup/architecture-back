<?php

namespace App\Filament\Resources\ClientQuestionnaires\Pages;

use App\Filament\Resources\ClientQuestionnaires\ClientQuestionnaireResource;
use Filament\Resources\Pages\ListRecords;

class ListClientQuestionnaires extends ListRecords
{
    protected static string $resource =
        ClientQuestionnaireResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
