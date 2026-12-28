<?php

namespace App\Filament\Resources\ClientSubscriptions\Pages;

use App\Filament\Resources\ClientSubscriptions\ClientSubscriptionResource;
use Filament\Resources\Pages\ViewRecord;

class ViewClientSubscription extends ViewRecord
{
    protected static string $resource = ClientSubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
