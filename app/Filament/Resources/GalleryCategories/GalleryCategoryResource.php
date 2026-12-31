<?php

namespace App\Filament\Resources\GalleryCategories;

use App\Filament\Resources\GalleryCategories\Pages\ListGalleryCategories;
use App\Filament\Resources\GalleryCategories\Pages\CreateGalleryCategory;
use App\Filament\Resources\GalleryCategories\Pages\EditGalleryCategory;
use App\Models\GalleryCategory;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Resources\GalleryCategories\RelationManagers\GalleryItemsRelationManager;

class GalleryCategoryResource extends Resource
{
    protected static ?string $model = GalleryCategory::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-folder';

    protected static string|UnitEnum|null $navigationGroup =
        'Public Gallery';

    protected static ?string $navigationLabel =
        'Gallery Images';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Category Information')
                ->schema([

                    TextInput::make('title_fa')
                        ->label('Persian Title')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('title_en')
                        ->label('English Title')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(160)
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),

                    TextInput::make('sort_order')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required(),

                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),

                ])
                ->columns(2)
                ->columnSpanFull(),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('id')
                    ->sortable(),

                TextColumn::make('title_fa')
                    ->label('Persian Title')
                    ->searchable(),

                TextColumn::make('title_en')
                    ->label('English Title')
                    ->searchable(),

                TextColumn::make('slug')
                    ->searchable(),

                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Images')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),

                TextColumn::make('sort_order')
                    ->sortable(),

            ])

            ->filters([
                TernaryFilter::make('is_active'),
            ])

            ->recordActions([
                EditAction::make()
                    ->label('Manage Images'),
            ])

            ->defaultSort('sort_order', 'asc');
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [

            'index' => ListGalleryCategories::route('/'),

            'create' => CreateGalleryCategory::route('/create'),

            'edit' => EditGalleryCategory::route('/{record}/edit'),

        ];
    }
    public static function getRelations(): array
    {
        return [
            GalleryItemsRelationManager::class,
        ];
    }
}
