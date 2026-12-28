<?php

namespace App\Filament\Resources\ClientSubscriptions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientSubscriptionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Client Subscriptions')
                ->schema([

                    TextEntry::make('id'),

                    TextEntry::make('client.name')->label('Client'),

                    TextEntry::make('plan_title_fa'),

                    TextEntry::make('plan_title_en'),

                    TextEntry::make('type')->badge(),

                    TextEntry::make('status')->badge(),

                    TextEntry::make('price_rial')
                        ->label('Price (Rial)'),

                    TextEntry::make('analysis_limit'),

                    TextEntry::make('analysis_remaining'),

                    TextEntry::make('image_limit'),

                    TextEntry::make('image_remaining'),

                    TextEntry::make('panorama_limit'),

                    TextEntry::make('panorama_remaining'),

                    TextEntry::make('starts_at')->dateTime(),

                    TextEntry::make('expires_at')->dateTime(),

                    TextEntry::make('cancelled_at')->dateTime(),

                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }
}
