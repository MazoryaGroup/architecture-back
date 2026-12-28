<?php

namespace App\Filament\Resources\SubscriptionOrders\Tables;

use App\Models\SubscriptionOrder;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SubscriptionOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('public_id')
                    ->label('Order ID')
                    ->searchable()
                    ->limit(12)
                    ->copyable(),

                TextColumn::make('client.name')
                    ->label('Client')
                    ->searchable(),

                TextColumn::make('plan_title_en')
                    ->label('Plan')
                    ->searchable(),

                TextColumn::make('price_rial')
                    ->label('Amount (Toman)')
                    ->formatStateUsing(
                        fn ($state) => number_format(intdiv((int) $state, 10))
                    ),

                TextColumn::make('status')->badge(),

                TextColumn::make('payment.status')
                    ->label('Payment')
                    ->badge()
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(SubscriptionOrder::STATUSES),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
