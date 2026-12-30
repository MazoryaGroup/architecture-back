<?php

namespace App\Filament\Resources\ClientReferralRewards\Pages;

use App\Filament\Resources\ClientReferralRewards\ClientReferralRewardResource;
use Filament\Resources\Pages\ViewRecord;

class ViewClientReferralReward extends ViewRecord
{
    protected static string $resource =
        ClientReferralRewardResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
