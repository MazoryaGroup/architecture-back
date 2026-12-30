<?php

namespace App\Filament\Resources\ClientReferrals\Pages;

use App\Filament\Resources\ClientReferrals\ClientReferralResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditClientReferral extends EditRecord
{
    protected static string $resource = ClientReferralResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
