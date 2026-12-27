<?php

namespace App\Filament\Resources\Clients;

use App\Filament\Resources\Clients\Pages\ManageClients;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use App\Models\Client;
use App\Models\ClientProject;
use App\Models\Service;

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Clients';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('name')
                ->label('Full Name')
                ->required()
                ->maxLength(255),

            Select::make('locale')
                ->label('Language')
                ->options([
                    'fa' => 'Persian',
                    'en' => 'English',
                ])
                ->required(),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Full Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('phone')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('locale')
                    ->label('Language')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'fa' => 'Persian',
                        'en' => 'English',
                        default => $state,
                    }),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),

                TextColumn::make('last_login_at')
                    ->label('Last Login')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->placeholder('Never'),

                TextColumn::make('created_at')
                    ->label('Registered At')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

            ])
            ->filters([

                TernaryFilter::make('is_active')
                    ->label('Account Status')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive'),

            ])
            ->recordActions([

                EditAction::make(),

                Action::make('changeStatus')
                    ->label(fn (Client $record) =>
                    $record->is_active
                        ? 'Deactivate'
                        : 'Activate'
                    )
                    ->icon('heroicon-o-power')
                    ->color(fn (Client $record) =>
                    $record->is_active
                        ? 'danger'
                        : 'success'
                    )
                    ->requiresConfirmation()
                    ->action(function (Client $record): void {
                        $record->is_active = !$record->is_active;
                        $record->save();
                    }),

            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageClients::route('/'),
        ];
    }
}
