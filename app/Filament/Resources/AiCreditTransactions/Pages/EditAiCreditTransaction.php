<?php

namespace App\Filament\Resources\AiCreditTransactions\Pages;

use App\Filament\Resources\AiCreditTransactions\AiCreditTransactionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAiCreditTransaction extends EditRecord
{
    protected static string $resource = AiCreditTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
