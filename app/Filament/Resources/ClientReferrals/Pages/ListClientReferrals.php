<?php

namespace App\Filament\Resources\ClientReferrals\Pages;

use App\Filament\Resources\ClientReferrals\ClientReferralResource;
use Filament\Resources\Pages\ListRecords;

class ListClientReferrals extends ListRecords
{
    protected static string $resource = ClientReferralResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
