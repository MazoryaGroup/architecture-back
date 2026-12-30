<?php

namespace App\Filament\Resources\ReferralSettings\Pages;

use App\Filament\Resources\ReferralSettings\ReferralSettingResource;
use App\Models\ReferralMilestone;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditReferralSetting extends EditRecord
{
    protected static string $resource =
        ReferralSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (
            !empty($data['is_active'])
            && !ReferralMilestone::query()
                ->where('is_active', true)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'data.is_active' =>
                    'Activate at least one referral milestone first.',
            ]);
        }

        return [
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }
}
