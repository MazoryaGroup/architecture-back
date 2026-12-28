<?php

namespace App\Filament\Resources\SubscriptionOrders\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SubscriptionOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Subscription Orders')
                ->schema([

                    TextEntry::make('public_id')
                        ->label('Order ID')->copyable(),

                    TextEntry::make('client.name')->label('Client'),

                    TextEntry::make('plan_title_fa')->label('Persian Plan'),

                    TextEntry::make('plan_title_en')->label('English Plan'),

                    TextEntry::make('price_rial')
                        ->label('Amount (Rial)'),

                    TextEntry::make('duration_days'),

                    TextEntry::make('analysis_limit'),

                    TextEntry::make('image_limit'),

                    TextEntry::make('panorama_limit'),

                    TextEntry::make('status')->badge(),

                    TextEntry::make('payment.status')
                        ->label('Payment Status')->badge(),

                    TextEntry::make('payment.ref_id')
                        ->label('Reference')->copyable(),

                    TextEntry::make('client_subscription_id'),

                    TextEntry::make('expires_at')->dateTime(),

                    TextEntry::make('paid_at')->dateTime(),

                    TextEntry::make('created_at')->dateTime(),

                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }
}
