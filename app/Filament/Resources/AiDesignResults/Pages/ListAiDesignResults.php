<?php


namespace App\Filament\Resources\AiDesignResults\Pages;

use App\Filament\Resources\AiDesignResults\AiDesignResultResource;
use Filament\Resources\Pages\ListRecords;

class ListAiDesignResults extends ListRecords
{
    protected static string $resource = AiDesignResultResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
