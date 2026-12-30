<?php


namespace App\Filament\Resources\ClientNotificationRules\Pages;

use App\Filament\Resources\ClientNotificationRules\ClientNotificationRuleResource;
use Filament\Resources\Pages\ListRecords;

class ListClientNotificationRules extends ListRecords
{
    protected static string $resource =
        ClientNotificationRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
