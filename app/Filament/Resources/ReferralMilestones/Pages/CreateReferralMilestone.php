<?php

namespace App\Filament\Resources\ReferralMilestones\Pages;

use App\Filament\Resources\ReferralMilestones\ReferralMilestoneResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateReferralMilestone extends CreateRecord
{
    protected static string $resource = ReferralMilestoneResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        

        $total =
            (int) ($data['analysis_reward'] ?? 0)
            + (int) ($data['image_reward'] ?? 0)
            + (int) ($data['panorama_reward'] ?? 0)
            + (int) ($data['discount_percent'] ?? 0);

        if ($total < 1) {
            throw ValidationException::withMessages([
                'data.analysis_reward' =>
                    'Configure at least one reward or discount.',
            ]);
        }

        return $data;
    }
}
