<?php

namespace App\Filament\Resources\GalleryItems;

use App\Filament\Resources\GalleryItems\Pages\ListGalleryItems;
use App\Filament\Resources\GalleryItems\Pages\CreateGalleryItem;
use App\Filament\Resources\GalleryItems\Pages\EditGalleryItem;
use App\Models\GalleryItem;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Model;

class GalleryItemResource extends Resource
{
    protected static ?string $model = GalleryItem::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-photo';

    protected static string|UnitEnum|null $navigationGroup =
        'Public Gallery';

    protected static ?string $navigationLabel =
        'Gallery Images';
    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Gallery Image')
                ->schema([

                    Select::make('gallery_category_id')
                        ->label('Category')
                        ->relationship('category', 'title_en')
                        ->searchable()
                        ->preload()
                        ->required(),

                    FileUpload::make('image_path')
                        ->label('Gallery Images')
                        ->disk('api_public')
                        ->directory('gallery')
                        ->visibility('public')
                        ->image()
                        ->multiple(fn (string $operation): bool =>
                            $operation === 'create'
                        )
                        ->reorderable()
                        ->maxFiles(fn (string $operation): int =>
                        $operation === 'create' ? 20 : 1
                        )
                        ->maxParallelUploads(3)
                        ->storeFiles(fn (string $operation): bool =>
                            $operation !== 'create'
                        )
                        ->acceptedFileTypes([
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ])
                        ->maxSize(10240)
                        ->required()
                        ->columnSpanFull(),

                    Toggle::make('is_active')
                        ->label('Published')
                        ->default(false),

                    TextInput::make('sort_order')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required(),

                ])
                ->columns(2)
                ->columnSpanFull(),

        ]);
    }



    public static function table(Table $table): Table
    {
        return $table

            ->columns([

                ImageColumn::make('image_path')
                    ->label('Image')
                    ->disk('api_public')
                    ->visibility('public')
                    ->width(100)
                    ->height(75),

                TextColumn::make('category.title_en')
                    ->label('Category')
                    ->badge(),

                IconColumn::make('is_active')
                    ->label('Published')
                    ->boolean(),

                TextColumn::make('sort_order')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

            ])

            ->filters([

                SelectFilter::make('gallery_category_id')
                    ->relationship('category', 'title_en')
                    ->label('Category'),

                TernaryFilter::make('is_active')
                    ->label('Published'),

            ])

            ->recordActions([
                EditAction::make(),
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

            'index' => ListGalleryItems::route('/'),

            'create' => CreateGalleryItem::route('/create'),

            'edit' => EditGalleryItem::route('/{record}/edit'),

        ];
    }
}
