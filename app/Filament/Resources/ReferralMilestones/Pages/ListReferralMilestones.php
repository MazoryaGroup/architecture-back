<?php

namespace App\Filament\Resources\ReferralMilestones\Pages;

use App\Filament\Resources\ReferralMilestones\ReferralMilestoneResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReferralMilestones extends ListRecords
{
    protected static string $resource = ReferralMilestoneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
