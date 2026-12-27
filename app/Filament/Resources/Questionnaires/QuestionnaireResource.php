<?php

namespace App\Filament\Resources\Questionnaires;

use App\Filament\Services\QuestionnaireVersionService;
use App\Models\Questionnaire;
use App\Models\User;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class QuestionnaireResource extends Resource
{
    protected static ?string $model = Questionnaire::class;

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup =
        'Client Management';

    protected static ?string $navigationLabel = 'Questionnaires';

    protected static ?string $recordTitleAttribute = 'title_en';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('title_fa')
                ->label('Persian Title')
                ->required()
                ->maxLength(255),

            TextInput::make('title_en')
                ->label('English Title')
                ->required()
                ->maxLength(255),

            Repeater::make('sections')
                ->label('Questionnaire Sections')
                ->schema([

                    TextInput::make('key')
                        ->label('Section Key')
                        ->required()
                        ->maxLength(100)
                        ->regex('/^[a-z][a-z0-9_]*$/'),

                    TextInput::make('title.fa')
                        ->label('Persian Title')
                        ->required(),

                    TextInput::make('title.en')
                        ->label('English Title')
                        ->required(),

                    Repeater::make('questions')
                        ->label('Questions')
                        ->schema([

                            TextInput::make('key')
                                ->label('Question Key')
                                ->required()
                                ->maxLength(100)
                                ->regex('/^[a-z][a-z0-9_]*$/'),

                            Select::make('type')
                                ->label('Question Type')
                                ->options([
                                    'single' => 'Single Choice',
                                    'multiple' => 'Multiple Choice',
                                ])
                                ->default('single')
                                ->required()
                                ->live(),

                            Textarea::make('label.fa')
                                ->label('Persian Question')
                                ->required()
                                ->rows(2),

                            Textarea::make('label.en')
                                ->label('English Question')
                                ->required()
                                ->rows(2),

                            Toggle::make('required')
                                ->label('Required Question')
                                ->default(true),

                            TextInput::make('max_choices')
                                ->label('Maximum Choices')
                                ->integer()
                                ->minValue(1)
                                ->helperText('Leave empty for unlimited choices.')
                                ->visible(
                                    fn (Get $get): bool =>
                                        $get('type') === 'multiple'
                                ),

                            Repeater::make('options')
                                ->label('Answer Options')
                                ->schema([

                                    TextInput::make('value')
                                        ->label('Option Key')
                                        ->required()
                                        ->maxLength(100)
                                        ->regex('/^(?![0-9]+$)[a-z0-9_]+$/'),

                                    TextInput::make('label.fa')
                                        ->label('Persian Option')
                                        ->required(),

                                    TextInput::make('label.en')
                                        ->label('English Option')
                                        ->required(),

                                ])
                                ->columns(3)
                                ->minItems(2)
                                ->addActionLabel('Add Option')
                                ->itemLabel(
                                    fn (array $state): ?string =>
                                    data_get($state, 'label.fa')
                                )
                                ->collapsed()
                                ->columnSpanFull(),

                        ])
                        ->columns(2)
                        ->minItems(1)
                        ->addActionLabel('Add Question')
                        ->itemLabel(
                            fn (array $state): ?string =>
                            data_get($state, 'label.fa')
                        )
                        ->collapsed()
                        ->columnSpanFull(),

                ])
                ->minItems(1)
                ->addActionLabel('Add Section')
                ->itemLabel(
                    fn (array $state): ?string =>
                    data_get($state, 'title.fa')
                )
                ->collapsed()
                ->columnSpanFull(),

        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('id')
                    ->sortable(),

                TextColumn::make('title_en')
                    ->label('Questionnaire')
                    ->searchable(),

                TextColumn::make('version')
                    ->badge()
                    ->sortable(),

                TextColumn::make('section_count')
                    ->label('Sections')
                    ->state(
                        fn (Questionnaire $record): int =>
                        count($record->sections ?? [])
                    ),

                TextColumn::make('question_count')
                    ->label('Questions')
                    ->state(
                        fn (Questionnaire $record): int =>
                        collect($record->sections ?? [])
                            ->sum(fn (array $section): int =>
                            count($section['questions'] ?? [])
                            )
                    ),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'warning',
                        'published' => 'success',
                        'archived' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('published_at')
                    ->label('Published At')
                    ->jalaliDateTime()
                    ->placeholder('Not published'),

            ])
            ->filters([

                SelectFilter::make('status')
                    ->options(Questionnaire::STATUSES),

            ])
            ->recordActions([

                ViewAction::make(),

                EditAction::make()
                    ->visible(
                        fn (Questionnaire $record): bool =>
                        static::canEdit($record)
                    ),

                Action::make('publish')
                    ->label('Publish')
                    ->icon('heroicon-o-rocket-launch')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(
                        'Publish this version and automatically archive the previous version?'
                    )
                    ->authorize(
                        fn (Questionnaire $record): bool =>
                        static::canManageVersions($record)
                    )
                    ->visible(
                        fn (Questionnaire $record): bool =>
                            $record->status === 'draft'
                    )
                    ->action(
                        fn (Questionnaire $record) =>
                        static::runVersionAction($record, 'publish')
                    ),

                Action::make('new_version')
                    ->label('New Version')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalDescription(
                        'Create a new editable draft based on this questionnaire?'
                    )
                    ->authorize(
                        fn (Questionnaire $record): bool =>
                        static::canManageVersions($record)
                    )
                    ->visible(
                        fn (Questionnaire $record): bool =>
                            in_array($record->status, ['published', 'archived'], true)
                            && ! Questionnaire::query()
                                ->where('slug', $record->slug)
                                ->where('version', '>', $record->version)
                                ->exists()
                    )
                    ->action(
                        fn (Questionnaire $record) =>
                        static::runVersionAction($record, 'new_version')
                    ),

                Action::make('archive')
                    ->label('Archive')
                    ->icon('heroicon-o-archive-box')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription(
                        'Archive this version? Existing customer responses will be preserved.'
                    )
                    ->authorize(
                        fn (Questionnaire $record): bool =>
                        static::canManageVersions($record)
                    )
                    ->visible(
                        fn (Questionnaire $record): bool =>
                            $record->status === 'published'
                    )
                    ->action(
                        fn (Questionnaire $record) =>
                        static::runVersionAction($record, 'archive')
                    ),

            ])
            ->defaultSort('id', 'desc');
    }

    public static function canEdit(Model $record): bool
    {
        return $record->status === 'draft'
            && parent::canEdit($record);
    }

    public static function canCreate(): bool
    {
        return false;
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
            'index' => Pages\ListQuestionnaires::route('/'),
            'view' => Pages\ViewQuestionnaire::route('/{record}'),
            'edit' => Pages\EditQuestionnaire::route('/{record}/edit'),
        ];
    }
    public static function canManageVersions(
        Questionnaire $record
    ): bool {

        $user = auth('web')->user();

        return $user instanceof User
            && $user->role === 'admin'
            && $user->is_active
            && static::canView($record);
    }
    protected static function runVersionAction(
        Questionnaire $record,
        string $operation
    ): void {

        abort_unless(static::canManageVersions($record), 403);

        try {

            $service = app(QuestionnaireVersionService::class);

            match ($operation) {
                'publish' => $service->publish($record),
                'new_version' => $service->createNewVersion($record),
                'archive' => $service->archive($record),
            };

            Notification::make()
                ->title(match ($operation) {
                    'publish' => 'Questionnaire published',
                    'new_version' => 'New draft version created',
                    'archive' => 'Questionnaire archived',
                })
                ->success()
                ->send();

        } catch (DomainException $exception) {

            Notification::make()
                ->title('Operation failed')
                ->body($exception->getMessage())
                ->warning()
                ->send();

        }
    }
}
