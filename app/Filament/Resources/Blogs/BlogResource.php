<?php

namespace App\Filament\Resources\Blogs;

use App\Filament\Resources\Blogs\Pages\CreateBlog;
use App\Filament\Resources\Blogs\Pages\EditBlog;
use App\Filament\Resources\Blogs\Pages\ListBlogs;
use App\Models\Blog;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class BlogResource extends Resource
{
    protected static ?string $model = Blog::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-newspaper';

    protected static ?string $navigationLabel = 'Blog';

    protected static ?string $recordTitleAttribute = 'slug';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Tabs::make('Blog')
                ->tabs([

                    Tab::make('General')
                        ->icon('heroicon-o-cog-6-tooth')
                        ->schema([

                            TextInput::make('slug')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                ->rules(['not_in:categories']),

                            Select::make('category')
                                ->options(Blog::categoryOptions())
                                ->searchable(),

                            FileUpload::make('cover_image')
                                ->label('Cover Image')
                                ->image()
                                ->acceptedFileTypes([
                                    'image/jpeg',
                                    'image/png',
                                    'image/webp',
                                ])
                                ->disk('api_public')
                                ->directory('blogs/covers')
                                ->visibility('public')
                                ->preventFilePathTampering()
                                ->maxSize(5120)
                                ->columnSpanFull(),

                            DateTimePicker::make('published_at')
                                ->label('Publication Date')
                                ->seconds(false)
                                ->helperText(
                                    'Leave empty for immediate publication.'
                                ),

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
                ->label('Article Title')
                ->required()
                ->maxLength(255),

            Textarea::make("translations.$locale.summary")
                ->label('Summary')
                ->rows(3)
                ->maxLength(2000),

            RichEditor::make("translations.$locale.content")
                ->label('Article Content')
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'link'],
                    ['h2', 'h3'],
                    ['alignStart', 'alignCenter', 'alignEnd'],
                    ['blockquote', 'bulletList', 'orderedList'],
                    ['undo', 'redo'],
                ])
                ->required()
                ->columnSpanFull(),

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
        Blog $blog,
        array $translations
    ): void {

        foreach (['fa', 'en'] as $locale) {

            if (!isset($translations[$locale])) {
                continue;
            }

            $fields = Arr::only($translations[$locale], [
                'title',
                'summary',
                'content',
                'meta_title',
                'meta_description',
            ]);

            if (isset($fields['content'])) {
                $fields['content'] = (string) str(
                    $fields['content']
                )->sanitizeHtml();
            }

            $blog->translations()->updateOrCreate(
                ['locale' => $locale],
                $fields
            );
        }
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['translations', 'author']);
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
                    ->label('Article')
                    ->state(fn (Blog $record) =>
                        $record->translations
                            ->firstWhere('locale', 'en')
                            ?->title ?? $record->slug
                    ),

                TextColumn::make('slug')
                    ->searchable(),

                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn ($state) =>
                        Blog::categoryOptions()[$state]
                        ?? $state
                    ),

                TextColumn::make('author.name')
                    ->label('Author'),

                TextColumn::make('publication_status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Blog $record) =>
                    !$record->is_active
                        ? 'Draft'
                        : ($record->published_at?->isFuture()
                        ? 'Scheduled'
                        : 'Published')
                    )
                    ->color(fn (string $state) => match ($state) {
                        'Published' => 'success',
                        'Scheduled' => 'warning',
                        default => 'gray',
                    }),

                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean(),

                TextColumn::make('published_at')
                    ->label('Publication Date')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

            ])
            ->filters([

                SelectFilter::make('category')
                    ->options(Blog::categoryOptions()),

                TernaryFilter::make('is_active')
                    ->label('Active'),

                TernaryFilter::make('is_featured')
                    ->label('Featured'),

            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlogs::route('/'),
            'create' => CreateBlog::route('/create'),
            'edit' => EditBlog::route('/{record}/edit'),
        ];
    }
}
