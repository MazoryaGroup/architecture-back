<?php

namespace App\Filament\Resources\SubscriptionPayments\Schemas;

use App\Models\SubscriptionPayment;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SubscriptionPaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Payment Information')

                ->schema([

                    TextEntry::make('order.public_id')
                        ->label('Order ID')
                        ->copyable(),

                    TextEntry::make('order.client.name')
                        ->label('Client'),

                    TextEntry::make('amount_rial')
                        ->label('Amount (Rial)'),

                    TextEntry::make('currency'),

                    TextEntry::make('gateway')
                        ->badge(),

                    TextEntry::make('gateway_mode')
                        ->badge(),

                    TextEntry::make('status')
                        ->badge(),

                    TextEntry::make('ref_id')
                        ->label('Reference')
                        ->copyable()
                        ->placeholder('—'),

                    TextEntry::make('request_code'),

                    TextEntry::make('verify_code'),

                    TextEntry::make('callback_status'),

                    TextEntry::make('fee_rial')
                        ->label('Fee (Rial)'),

                    TextEntry::make('error_code'),

                    TextEntry::make('initiated_at')
                        ->dateTime(),

                    TextEntry::make('callback_received_at')
                        ->dateTime(),

                    TextEntry::make('verified_at')
                        ->dateTime(),

                    TextEntry::make('created_at')
                        ->dateTime(),

                ])

                ->columns(2)

                ->columnSpanFull(),

            /*
            |--------------------------------------------------------------------------
            | Payment Recovery
            |--------------------------------------------------------------------------
            */

            Section::make('Payment Recovery')

                ->schema([

                    TextEntry::make('recovery_status')
                        ->label('Recovery Status')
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
                            default => 'gray',
                        }),

                    TextEntry::make('recovery_gateway_status')
                        ->label('Last Gateway Status')
                        ->badge()
                        ->placeholder('—'),

                    TextEntry::make('recovery_attempts')
                        ->label('Recovery Attempts'),

                    TextEntry::make('recovery_last_at')
                        ->label('Last Check')
                        ->dateTime('Y-m-d H:i:s')
                        ->placeholder('Not checked'),

                    TextEntry::make('recovery_next_at')
                        ->label('Next Scheduled Check')
                        ->dateTime('Y-m-d H:i:s')
                        ->placeholder('Not scheduled'),

                ])

                ->columns(2)

                ->columnSpanFull(),

        ]);
    }
}
