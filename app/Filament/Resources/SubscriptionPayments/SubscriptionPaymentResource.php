<?php

namespace App\Filament\Resources\SubscriptionPayments;

use App\Models\SubscriptionPayment;
use App\Filament\Resources\SubscriptionPayments\Pages;
use App\Filament\Resources\SubscriptionPayments\Schemas\SubscriptionPaymentInfolist;
use App\Filament\Resources\SubscriptionPayments\Tables\SubscriptionPaymentsTable;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SubscriptionPaymentResource extends Resource
{
    protected static ?string $model = SubscriptionPayment::class;

    protected static ?string $navigationLabel = 'Subscription Payments';

    public static function getNavigationGroup(): string
    {
        return 'Subscription & Billing';
    }

    public static function infolist(Schema $schema): Schema
    {
        return SubscriptionPaymentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubscriptionPaymentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubscriptionPayments::route('/'),
            'view' => Pages\ViewSubscriptionPayment::route('/{record}'),
        ];
    }
}
