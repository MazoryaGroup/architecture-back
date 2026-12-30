<?php

namespace App\Filament\Resources\ClientReferralRewards\Pages;

use App\Filament\Resources\ClientReferralRewards\ClientReferralRewardResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditClientReferralReward extends EditRecord
{
    protected static string $resource = ClientReferralRewardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
