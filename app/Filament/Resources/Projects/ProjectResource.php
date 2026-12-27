<?php

namespace App\Filament\Resources\Projects;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Project;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Projects';

    protected static ?string $recordTitleAttribute = 'slug';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Tabs::make('Project')
                ->tabs([

                    Tab::make('General')
                        ->icon('heroicon-o-cog-6-tooth')
                        ->schema([

                            TextInput::make('slug')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                ->maxLength(255),

                            Select::make('category')
                                ->options(Project::categoryOptions())
                                ->required(),

                            TextInput::make('year')
                                ->integer()
                                ->nullable()
                                ->minValue(1900)
                                ->maxValue(2100),

                            TextInput::make('area')
                                ->label('Area')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(9999999999.99)
                                ->suffix('m²'),

                            FileUpload::make('cover_image')
                                ->label('Cover Image')
                                ->image()
                                ->acceptedFileTypes([
                                    'image/jpeg',
                                    'image/png',
                                    'image/webp',
                                ])
                                ->disk('api_public')
                                ->directory('projects/covers')
                                ->visibility('api_public')
                                ->preventFilePathTampering()
                                ->maxSize(5120)
                                ->columnSpanFull(),

                            FileUpload::make('gallery')
                                ->label('Gallery')
                                ->image()
                                ->acceptedFileTypes([
                                    'image/jpeg',
                                    'image/png',
                                    'image/webp',
                                ])
                                ->multiple()
                                ->reorderable()
                                ->disk('api_public')
                                ->directory('projects/gallery')
                                ->visibility('api_public')
                                ->preventFilePathTampering()
                                ->maxFiles(20)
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

    protected static function translationFields(
        string $locale
    ): array {
        return [

            TextInput::make("translations.$locale.title")
                ->label('Title')
                ->required()
                ->maxLength(255),

            TextInput::make("translations.$locale.location")
                ->label('Location')
                ->maxLength(255),

            Textarea::make("translations.$locale.summary")
                ->label('Summary')
                ->rows(3)
                ->maxLength(2000),

            Textarea::make("translations.$locale.description")
                ->label('Description')
                ->rows(8),

            TextInput::make("translations.$locale.meta_title")
                ->label('SEO Title')
                ->maxLength(255),

            Textarea::make("translations.$locale.meta_description")
                ->label('SEO Description')
                ->maxLength(500),

        ];
    }

    public static function saveTranslations(
        Project $project,
        array $translations
    ): void {
        foreach (['fa', 'en'] as $locale) {

            if (!isset($translations[$locale])) {
                continue;
            }

            $project->translations()->updateOrCreate(
                ['locale' => $locale],

                Arr::only($translations[$locale], [
                    'title',
                    'summary',
                    'description',
                    'location',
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

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                ImageColumn::make('cover_image')
                    ->label('Cover')
                    ->disk('api_public')
                    ->visibility('api_public'),

                TextColumn::make('title')
                    ->label('Project Title')
                    ->state(fn (Project $record) =>
                        $record->translations
                            ->firstWhere('locale', 'en')
                            ?->title ?? $record->slug
                    ),

                TextColumn::make('slug')
                    ->searchable(),

                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn ($state) =>
                        Project::categoryOptions()[$state]
                        ?? $state
                    ),

                TextColumn::make('year')
                    ->sortable(),

                TextColumn::make('area')
                    ->suffix(' m²'),

                IconColumn::make('is_active')
                    ->label('Published')
                    ->boolean(),

                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->dateTime('Y/m/d')
                    ->sortable(),

            ])
            ->filters([

                SelectFilter::make('category')
                    ->options(Project::categoryOptions()),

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

    public static function getPages(): array
    {
        return [

            'index' => ListProjects::route('/'),

            'create' => CreateProject::route('/create'),

            'edit' => EditProject::route('/{record}/edit'),

        ];
    }
}
