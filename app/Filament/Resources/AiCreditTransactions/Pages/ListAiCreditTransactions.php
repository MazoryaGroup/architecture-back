<?php

namespace App\Filament\Resources\AiCreditTransactions\Pages;

use App\Filament\Resources\AiCreditTransactions\AiCreditTransactionResource;
use Filament\Resources\Pages\ListRecords;

class ListAiCreditTransactions extends ListRecords
{
    protected static string $resource = AiCreditTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
