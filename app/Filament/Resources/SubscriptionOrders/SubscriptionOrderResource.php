<?php

namespace App\Filament\Resources\SubscriptionOrders;

use App\Models\SubscriptionOrder;
use App\Filament\Resources\SubscriptionOrders\Pages;
use App\Filament\Resources\SubscriptionOrders\Schemas\SubscriptionOrderInfolist;
use App\Filament\Resources\SubscriptionOrders\Tables\SubscriptionOrdersTable;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SubscriptionOrderResource extends Resource
{
    protected static ?string $model = SubscriptionOrder::class;

    protected static ?string $navigationLabel = 'Subscription Orders';

    public static function getNavigationGroup(): string
    {
        return 'Subscription & Billing';
    }

    public static function infolist(Schema $schema): Schema
    {
        return SubscriptionOrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubscriptionOrdersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubscriptionOrders::route('/'),
            'view' => Pages\ViewSubscriptionOrder::route('/{record}'),
        ];
    }
}
