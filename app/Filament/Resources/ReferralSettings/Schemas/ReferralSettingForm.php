<?php

namespace App\Filament\Resources\ReferralSettings\Schemas;

use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ReferralSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Toggle::make('is_active')
                ->label('Enable referral program')
                ->helperText(
                    'Configure rewards using Referral Milestones.'
                )
                ->required(),

        ]);
    }
}
