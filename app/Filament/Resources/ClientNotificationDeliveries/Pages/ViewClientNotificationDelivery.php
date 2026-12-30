<?php

namespace App\Filament\Resources\ClientNotificationDeliveries\Pages;

use App\Filament\Resources\ClientNotificationDeliveries\ClientNotificationDeliveryResource;
use Filament\Resources\Pages\ViewRecord;

class ViewClientNotificationDelivery extends ViewRecord
{
    protected static string $resource =
        ClientNotificationDeliveryResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
