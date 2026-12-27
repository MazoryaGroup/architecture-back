<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Users';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('role', 'admin');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            FileUpload::make('avatar')
                ->label('Profile Image')
                ->image()
                ->avatar()
                ->disk('api_public')
                ->directory('users/avatars')
                ->visibility('api_public')
                ->acceptedFileTypes([
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                ])
                ->preventFilePathTampering()
                ->maxSize(2048)
                ->columnSpanFull(),

            TextInput::make('name')
                ->label('Full Name')
                ->required()
                ->maxLength(255),

            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(255),

            TextInput::make('phone')
                ->label('Phone Number')
                ->tel()
                ->maxLength(20),

            TextInput::make('password')
                ->label('Password')
                ->password()
                ->revealable()
                ->minLength(12)
                ->maxLength(72)
                ->formatStateUsing(fn () => null)
                ->required(
                    fn (string $operation): bool =>
                        $operation === 'create'
                )
                ->saved(fn ($state): bool => filled($state)),

        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([

            ImageColumn::make('avatar')
                ->label('Avatar')
                ->disk('api_public')
                ->circular(),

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

            TextColumn::make('role')
                ->badge()
                ->color('success'),

            IconColumn::make('is_active')
                ->label('Active')
                ->boolean(),

            TextColumn::make('created_at')
                ->label('Created At')
                ->dateTime('Y/m/d H:i')
                ->sortable(),

        ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
