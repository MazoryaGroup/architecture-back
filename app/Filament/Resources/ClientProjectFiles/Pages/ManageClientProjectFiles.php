<?php

namespace App\Filament\Resources\ClientProjectFiles\Pages;

use App\Filament\Resources\ClientProjectFiles\ClientProjectFileResource;
use Filament\Resources\Pages\ManageRecords;

class ManageClientProjectFiles extends ManageRecords
{
    protected static string $resource =
        ClientProjectFileResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
