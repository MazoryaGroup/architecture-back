<?php

namespace App\Filament\Resources\ClientReferralRewards\Tables;

use App\Models\ClientReferralReward;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClientReferralRewardsTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('id')
                    ->sortable(),

                TextColumn::make('client.name')
                    ->searchable()
                    ->label('Client'),

                TextColumn::make('milestone.title_en')
                    ->label('Milestone'),

                TextColumn::make('required_referrals')
                    ->label('Threshold')
                    ->sortable(),

                TextColumn::make('analysis_reward')
                    ->label('Analysis'),

                TextColumn::make('image_reward')
                    ->label('Images'),

                TextColumn::make('panorama_reward')
                    ->label('Panoramas'),

                TextColumn::make('discount_percent')
                    ->label('Discount')
                    ->suffix('%'),

                TextColumn::make('quota_status')
                    ->badge()
                    ->colors([
                        'gray' => 'none',
                        'warning' => 'pending',
                        'success' => 'granted',
                    ]),

                TextColumn::make('discount_status')
                    ->badge()
                    ->colors([
                        'gray' => 'none',
                        'success' => 'available',
                        'warning' => 'reserved',
                        'info' => 'redeemed',
                    ]),

                TextColumn::make('created_at')
                    ->label('Earned at')
                    ->dateTime()
                    ->sortable(),

            ])

            ->filters([

                SelectFilter::make('quota_status')
                    ->options(ClientReferralReward::QUOTA_STATUSES),

                SelectFilter::make('discount_status')
                    ->options(ClientReferralReward::DISCOUNT_STATUSES),

            ])

            ->defaultSort('id', 'desc')

            ->recordActions([
                ViewAction::make(),
            ])

            ->toolbarActions([]);
    }
}
