<?php

namespace App\Filament\Resources\SubscriptionPlans\Tables;

use App\Models\SubscriptionPlan;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SubscriptionPlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('title_fa')
                    ->label('Persian Title')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('title_en')
                    ->label('English Title')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string =>
                            SubscriptionPlan::TYPES[$state] ?? $state
                    )
                    ->color(
                        fn (string $state): string =>
                        $state === 'trial'
                            ? 'success'
                            : 'primary'
                    ),

                TextColumn::make('price_rial')
                    ->label('Price (Toman)')
                    ->formatStateUsing(
                        fn ($state): string =>
                        number_format(
                            intdiv((int) $state, 10)
                        )
                    )
                    ->sortable(),

                TextColumn::make('duration_days')
                    ->label('Duration')
                    ->suffix(' Days')
                    ->sortable(),

                TextColumn::make('analysis_limit')
                    ->label('AI Analysis')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('image_limit')
                    ->label('AI Images')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('panorama_limit')
                    ->label('360° Panorama')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),

            ])
            ->filters([

                SelectFilter::make('type')
                    ->options(SubscriptionPlan::TYPES),

                TernaryFilter::make('is_active')
                    ->label('Active'),

            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('sort_order', 'asc');
    }
}
