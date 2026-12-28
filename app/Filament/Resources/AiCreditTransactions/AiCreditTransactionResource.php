<?php

namespace App\Filament\Resources\AiCreditTransactions;

use App\Models\AiCreditTransaction;
use App\Filament\Resources\AiCreditTransactions\Pages;
use App\Filament\Resources\AiCreditTransactions\Schemas\AiCreditTransactionInfolist;
use App\Filament\Resources\AiCreditTransactions\Tables\AiCreditTransactionsTable;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class AiCreditTransactionResource extends Resource
{
    protected static ?string $model = AiCreditTransaction::class;

    protected static ?string $navigationLabel = 'Quota Transactions';

    public static function getNavigationGroup(): string
    {
        return 'Subscription & Billing';
    }

    public static function infolist(Schema $schema): Schema
    {
        return AiCreditTransactionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AiCreditTransactionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAiCreditTransactions::route('/'),
            'view' => Pages\ViewAiCreditTransaction::route('/{record}'),
        ];
    }
}
