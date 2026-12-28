<?php

namespace App\Filament\Resources\AiCreditTransactions\Tables;

use App\Models\AiCreditTransaction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AiCreditTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('id')->sortable(),

                TextColumn::make('subscription.client.name')
                    ->label('Client'),

                TextColumn::make('client_subscription_id')
                    ->label('Subscription ID'),

                TextColumn::make('operation')->badge(),

                TextColumn::make('type')->badge(),

                TextColumn::make('credits_delta')
                    ->label('Quota Change'),

                TextColumn::make('balance_after')
                    ->label('Balance After'),

                TextColumn::make('ai_design_job_id')
                    ->label('AI Job'),

                TextColumn::make('created_at')
                    ->dateTime()->sortable(),

            ])
            ->filters([

                SelectFilter::make('type')
                    ->options(AiCreditTransaction::TYPES),

                SelectFilter::make('operation')
                    ->options(AiCreditTransaction::OPERATIONS),

            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
