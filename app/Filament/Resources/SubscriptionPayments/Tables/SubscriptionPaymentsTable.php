<?php

namespace App\Filament\Resources\SubscriptionPayments\Tables;

use App\Models\SubscriptionPayment;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SubscriptionPaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('order.public_id')
                    ->label('Order ID')
                    ->limit(12)
                    ->copyable(),

                TextColumn::make('order.client.name')
                    ->label('Client')
                    ->searchable(),

                TextColumn::make('amount_rial')
                    ->label('Amount (Toman)')
                    ->formatStateUsing(
                        fn ($state) => number_format(
                            intdiv((int) $state, 10)
                        )
                    ),

                TextColumn::make('gateway')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('gateway_mode')
                    ->label('Mode')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Payment')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'verified' => 'success',
                        'failed', 'cancelled' => 'danger',
                        'review' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('recovery_status')
                    ->label('Recovery')
                    ->badge()
                    ->placeholder('Not checked')
                    ->formatStateUsing(
                        fn ($state) =>
                            SubscriptionPayment::RECOVERY_STATUSES[$state]
                            ?? $state
                    )
                    ->color(fn ($state) => match ($state) {
                        'fulfilled' => 'success',
                        'manual_review' => 'danger',
                        'verification_review',
                        'verified_unfulfilled',
                        'inquiry_unavailable' => 'warning',
                        'waiting',
                        'busy',
                        'manual_retry',
                        'manual_retry_processing' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('recovery_attempts')
                    ->label('Attempts')
                    ->sortable(),

                TextColumn::make('recovery_gateway_status')
                    ->label('Gateway Status')
                    ->badge()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('recovery_next_at')
                    ->label('Next Retry')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('ref_id')
                    ->label('Reference')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—'),

                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

            ])

            ->filters([

                SelectFilter::make('status')
                    ->label('Payment Status')
                    ->options(SubscriptionPayment::STATUSES),

                SelectFilter::make('recovery_status')
                    ->label('Recovery Status')
                    ->options(
                        SubscriptionPayment::RECOVERY_STATUSES
                    ),

                SelectFilter::make('gateway_mode')
                    ->label('Gateway Mode')
                    ->options([
                        'sandbox' => 'Sandbox',
                        'live' => 'Live',
                    ]),

            ])

            ->defaultSort('id', 'desc')

            ->recordActions([
                ViewAction::make(),
            ])

            ->toolbarActions([]);
    }
}
