<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-envelope';

    protected static ?string $navigationLabel = 'Contact Messages';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('name')
                ->disabled(),

            TextInput::make('email')
                ->disabled(),

            TextInput::make('phone')
                ->disabled(),

            TextInput::make('subject')
                ->disabled(),

            TextInput::make('locale')
                ->label('Language')
                ->disabled(),

            Textarea::make('message')
                ->rows(8)
                ->disabled()
                ->columnSpanFull(),

            Select::make('status')
                ->options(ContactMessage::STATUSES)
                ->required(),

        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('name')
                    ->searchable(),

                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('phone')
                    ->searchable(),

                TextColumn::make('subject')
                    ->searchable()
                    ->limit(30),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) =>
                        ContactMessage::STATUSES[$state] ?? $state
                    )
                    ->color(fn ($state) => match ($state) {
                        'new' => 'warning',
                        'read' => 'info',
                        'resolved' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Received At')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

            ])
            ->filters([

                SelectFilter::make('status')
                    ->options(ContactMessage::STATUSES),

                SelectFilter::make('locale')
                    ->label('Language')
                    ->options([
                        'fa' => 'Persian',
                        'en' => 'English',
                    ]),

            ])
            ->recordActions([

                EditAction::make()
                    ->label('Open')
                    ->icon('heroicon-o-envelope-open')
                    ->modalHeading('Contact Message')
                    ->modalSubmitActionLabel('Save Status')
                    ->using(function (
                        ContactMessage $record,
                        array $data
                    ): ContactMessage {

                        $record->status = $data['status'];

                        $record->save();

                        return $record;
                    }),

            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ContactMessage::where('status', 'new')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor():
    string|array|null
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContactMessages::route('/'),
        ];
    }
}
