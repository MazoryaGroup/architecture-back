<?php

namespace App\Filament\Resources\AiDesignJobs\Pages;

use App\Filament\Resources\AiDesignJobs\AiDesignJobResource;
use Filament\Resources\Pages\ListRecords;

class ListAiDesignJobs extends ListRecords
{
    protected static string $resource = AiDesignJobResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
