<?php


namespace App\Filament\Resources\ClientNotificationRules\Pages;

use App\Filament\Resources\ClientNotificationRules\ClientNotificationRuleResource;
use Filament\Resources\Pages\EditRecord;

class EditClientNotificationRule extends EditRecord
{
    protected static string $resource =
        ClientNotificationRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return ClientNotificationRuleResource::getUrl('index');
    }
}
