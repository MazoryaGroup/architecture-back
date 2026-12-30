<?php

namespace App\Filament\Resources\ClientReferrals\Tables;

use App\Models\ClientReferral;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClientReferralsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('referrer.name')
                    ->label('Referrer')
                    ->searchable(),

                TextColumn::make('referred.name')
                    ->label('Referred client')
                    ->searchable(),

                TextColumn::make('referralCode.code')
                    ->label('Referral code')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'qualified' => 'info',
                        'rewarded' => 'success',
                        'skipped' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('analysis_reward')->label('Analysis'),

                TextColumn::make('image_reward')->label('Images'),

                TextColumn::make('panorama_reward')->label('Panorama'),

                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ClientReferral::STATUSES),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
