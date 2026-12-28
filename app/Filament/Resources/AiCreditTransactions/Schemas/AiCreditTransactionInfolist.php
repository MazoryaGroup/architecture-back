<?php

namespace App\Filament\Resources\AiCreditTransactions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AiCreditTransactionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Quota Transactions')
                ->schema([

                    TextEntry::make('id'),

                    TextEntry::make('subscription.client.name')
                        ->label('Client'),

                    TextEntry::make('client_subscription_id'),

                    TextEntry::make('ai_design_job_id'),

                    TextEntry::make('type')->badge(),

                    TextEntry::make('operation')->badge(),

                    TextEntry::make('credits_delta'),

                    TextEntry::make('balance_after'),

                    TextEntry::make('reason'),

                    TextEntry::make('created_at')->dateTime(),

                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }
}
