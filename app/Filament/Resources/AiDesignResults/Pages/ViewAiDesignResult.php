<?php

namespace App\Filament\Resources\AiDesignResults\Pages;

use App\Filament\Resources\AiDesignResults\AiDesignResultResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAiDesignResult extends ViewRecord
{
    protected static string $resource = AiDesignResultResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
