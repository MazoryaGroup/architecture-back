<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-briefcase';

    protected static ?string $navigationLabel = 'Services';

    protected static ?string $recordTitleAttribute = 'slug';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Tabs::make('Service')
                ->tabs([

                    Tab::make('General')
                        ->icon('heroicon-o-cog-6-tooth')
                        ->schema([

                            TextInput::make('slug')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),

                            TextInput::make('icon')
                                ->label('Icon')
                                ->maxLength(100)
                                ->regex('/^[a-z0-9-]+$/')
                                ->placeholder('heroicon-o-home'),

                            FileUpload::make('cover_image')
                                ->label('Cover Image')
                                ->image()
                                ->acceptedFileTypes([
                                    'image/jpeg',
                                    'image/png',
                                    'image/webp',
                                ])
                                ->disk('api_public')
                                ->directory('services/covers')
                                ->visibility('public')
                                ->preventFilePathTampering()
                                ->maxSize(5120)
                                ->columnSpanFull(),

                            TextInput::make('sort_order')
                                ->integer()
                                ->minValue(0)
                                ->default(0)
                                ->required(),

                            Toggle::make('is_active')
                                ->label('Published')
                                ->default(false),

                            Toggle::make('is_featured')
                                ->label('Featured')
                                ->default(false),

                        ])->columns(2),

                    Tab::make('Persian')
                        ->icon('heroicon-o-language')
                        ->schema(
                            static::translationFields('fa')
                        ),

                    Tab::make('English')
                        ->icon('heroicon-o-language')
                        ->schema(
                            static::translationFields('en')
                        ),

                ])->columnSpanFull(),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Translation Fields
    |--------------------------------------------------------------------------
    */

    protected static function translationFields(
        string $locale
    ): array {

        return [

            TextInput::make("translations.$locale.title")
                ->label('Service Title')
                ->required()
                ->maxLength(255),

            Textarea::make("translations.$locale.summary")
                ->label('Summary')
                ->rows(3)
                ->maxLength(2000),

            Textarea::make("translations.$locale.description")
                ->label('Description')
                ->rows(8),

            Repeater::make("translations.$locale.features")
                ->label('Service Features')
                ->simple(
                    TextInput::make('feature')
                        ->required()
                        ->maxLength(255)
                )
                ->defaultItems(0)
                ->maxItems(20)
                ->addActionLabel('Add Feature'),

            TextInput::make("translations.$locale.meta_title")
                ->label('SEO Title')
                ->maxLength(255),

            Textarea::make("translations.$locale.meta_description")
                ->label('SEO Description')
                ->maxLength(500),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Save Translations
    |--------------------------------------------------------------------------
    */

    public static function saveTranslations(
        Service $service,
        array $translations
    ): void {

        foreach (['fa', 'en'] as $locale) {

            if (!isset($translations[$locale])) {
                continue;
            }

            $service->translations()->updateOrCreate(

                ['locale' => $locale],

                Arr::only($translations[$locale], [
                    'title',
                    'summary',
                    'description',
                    'features',
                    'meta_title',
                    'meta_description',
                ])

            );
        }
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('translations');
    }

    /*
    |--------------------------------------------------------------------------
    | Table
    |--------------------------------------------------------------------------
    */

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                ImageColumn::make('cover_image')
                    ->label('Cover')
                    ->disk('api_public')
                    ->visibility('public'),

                TextColumn::make('title')
                    ->label('Service')
                    ->state(fn (Service $record) =>
                        $record->translations
                            ->firstWhere('locale', 'en')
                            ?->title ?? $record->slug
                    ),

                TextColumn::make('slug')
                    ->searchable(),

                IconColumn::make('is_active')
                    ->label('Published')
                    ->boolean(),

                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean(),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime('Y/m/d')
                    ->sortable(),

            ])
            ->filters([

                TernaryFilter::make('is_active')
                    ->label('Published'),

                TernaryFilter::make('is_featured')
                    ->label('Featured'),

            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('sort_order', 'asc');
    }

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    */

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
