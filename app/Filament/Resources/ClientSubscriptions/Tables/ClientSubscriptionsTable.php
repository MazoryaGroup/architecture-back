<?php

namespace App\Filament\Resources\ClientSubscriptions\Tables;

use App\Models\ClientSubscription;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClientSubscriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('id')->sortable(),

                TextColumn::make('client.name')
                    ->label('Client')->searchable(),

                TextColumn::make('plan_title_en')
                    ->label('Plan')->searchable(),

                TextColumn::make('type')->badge(),

                TextColumn::make('status')->badge(),

                TextColumn::make('analysis_remaining')
                    ->label('Analysis Left'),

                TextColumn::make('image_remaining')
                    ->label('Images Left'),

                TextColumn::make('panorama_remaining')
                    ->label('360 Left'),

                TextColumn::make('expires_at')
                    ->dateTime()->sortable(),

            ])
            ->filters([

                SelectFilter::make('status')
                    ->options(ClientSubscription::STATUSES),

                SelectFilter::make('type')
                    ->options([
                        'trial' => 'Trial',
                        'paid' => 'Paid',
                    ]),

            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
