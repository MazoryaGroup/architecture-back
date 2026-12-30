<?php

namespace App\Filament\Resources\ReferralMilestones\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ReferralMilestonesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('title_en')
                    ->label('Milestone')
                    ->searchable(),

                TextColumn::make('required_referrals')
                    ->label('Required referrals')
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

                TextColumn::make('rewards_count')
                    ->counts('rewards')
                    ->label('Earned rewards'),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),

            ])
            ->filters([
                TernaryFilter::make('is_active'),
            ])
            ->defaultSort('required_referrals')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
