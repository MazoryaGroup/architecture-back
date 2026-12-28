<?php

namespace App\Filament\Resources\ClientSubscriptions;

use App\Models\ClientSubscription;
use App\Filament\Resources\ClientSubscriptions\Pages;
use App\Filament\Resources\ClientSubscriptions\Schemas\ClientSubscriptionInfolist;
use App\Filament\Resources\ClientSubscriptions\Tables\ClientSubscriptionsTable;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class ClientSubscriptionResource extends Resource
{
    protected static ?string $model = ClientSubscription::class;

    protected static ?string $navigationLabel = 'Client Subscriptions';

    public static function getNavigationGroup(): string
    {
        return 'Subscription & Billing';
    }

    public static function infolist(Schema $schema): Schema
    {
        return ClientSubscriptionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientSubscriptionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClientSubscriptions::route('/'),
            'view' => Pages\ViewClientSubscription::route('/{record}'),
        ];
    }
}
