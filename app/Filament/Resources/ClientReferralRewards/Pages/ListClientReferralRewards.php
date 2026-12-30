<?php

namespace App\Filament\Resources\ClientReferralRewards\Pages;

use App\Filament\Resources\ClientReferralRewards\ClientReferralRewardResource;
use Filament\Resources\Pages\ListRecords;

class ListClientReferralRewards extends ListRecords
{
    protected static string $resource =
        ClientReferralRewardResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
