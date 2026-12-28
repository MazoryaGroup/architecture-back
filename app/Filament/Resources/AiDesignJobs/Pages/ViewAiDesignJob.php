<?php


namespace App\Filament\Resources\AiDesignJobs\Pages;

use App\Filament\Resources\AiDesignJobs\AiDesignJobResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAiDesignJob extends ViewRecord
{
    protected static string $resource = AiDesignJobResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
