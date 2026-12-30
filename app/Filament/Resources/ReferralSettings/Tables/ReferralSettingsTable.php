<?php

namespace App\Filament\Resources\ReferralSettings\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReferralSettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                IconColumn::make('is_active')
                    ->label('Referral program enabled')
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label('Last updated')
                    ->dateTime(),

            ])

            ->recordActions([
                EditAction::make(),
            ])

            ->toolbarActions([]);
    }
}
