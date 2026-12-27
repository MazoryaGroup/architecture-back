<?php

namespace App\Filament\Resources\ClientQuestionnaires;

use App\Filament\Resources\ClientQuestionnaire;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ClientQuestionnaireResource extends Resource
{
    protected static ?string $model = ClientQuestionnaire::class;

    protected static string|\BackedEnum|null $navigationIcon =
        'heroicon-o-document-check';

    protected static string|\UnitEnum|null $navigationGroup =
        'Client Management';

    protected static ?string $navigationLabel =
        'Client Questionnaires';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('id')
                    ->sortable(),

                TextColumn::make('clientProject.client.name')
                    ->label('Client')
                    ->searchable(),

                TextColumn::make('clientProject.title')
                    ->label('Project')
                    ->searchable(),

                TextColumn::make('questionnaire.version')
                    ->label('Version')
                    ->badge(),

                TextColumn::make('status')
                    ->badge()
                    ->color('success'),

                TextColumn::make('submitted_at')
                    ->label('Submitted At')
                    ->jalaliDateTime()
                    ->sortable(),

            ])
            ->recordActions([
                ViewAction::make()
                    ->label('View Answers'),
            ])
            ->defaultSort('submitted_at', 'desc');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Client Information')
                ->schema([

                    TextEntry::make('clientProject.client.name')
                        ->label('Client Name'),

                    TextEntry::make('clientProject.client.email')
                        ->label('Email'),

                    TextEntry::make('clientProject.client.phone')
                        ->label('Phone'),

                    TextEntry::make('clientProject.title')
                        ->label('Project'),

                    TextEntry::make('questionnaire.version')
                        ->label('Questionnaire Version')
                        ->badge(),
                    TextEntry::make('reference_url')
                        ->label('Design Reference URL')
                        ->placeholder('Not provided')
                        ->columnSpanFull(),

                    TextEntry::make('submitted_at')
                        ->label('Submitted Date')
                        ->jalaliDateTime(),

                ])
                ->columns(3)
                ->columnSpanFull(),

            Section::make('Questionnaire Answers')
                ->schema([

                    RepeatableEntry::make('response_sections')
                        ->hiddenLabel()
                        ->state(
                            fn (ClientQuestionnaire $record): array =>
                            static::responseSections($record)
                        )
                        ->schema([

                            TextEntry::make('title')
                                ->hiddenLabel()
                                ->weight('bold'),

                            RepeatableEntry::make('questions')
                                ->hiddenLabel()
                                ->schema([

                                    TextEntry::make('question')
                                        ->label('Question'),

                                    TextEntry::make('answer')
                                        ->label('Answer')
                                        ->listWithLineBreaks()
                                        ->placeholder('Not answered'),

                                ])
                                ->columns(2)
                                ->columnSpanFull(),

                        ])
                        ->columnSpanFull(),

                ])
                ->columnSpanFull(),

        ]);
    }

    protected static function responseSections(
        ClientQuestionnaire $record
    ): array {

        $answers = $record->answers ?? [];

        $result = [];

        foreach ($record->questionnaire->sections as $section) {

            $questions = [];

            foreach ($section['questions'] as $question) {

                $answer = $answers[$question['key']] ?? null;

                $selectedValues = is_array($answer)
                    ? $answer
                    : ($answer !== null ? [$answer] : []);

                $selectedLabels = [];

                foreach ($selectedValues as $value) {

                    foreach ($question['options'] as $option) {

                        if ($option['value'] === $value) {

                            $selectedLabels[] =
                                $option['label']['fa']
                                ?? $option['label']['en'];

                            break;
                        }
                    }
                }

                $questions[] = [
                    'question' =>
                        $question['label']['fa']
                        ?? $question['label']['en'],

                    'answer' => $selectedLabels,
                ];
            }

            $result[] = [
                'title' =>
                    $section['title']['fa']
                    ?? $section['title']['en'],

                'questions' => $questions,
            ];
        }

        return $result;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', 'submitted')
            ->with([
                'clientProject.client',
                'questionnaire',
            ]);
    }

    public static function canViewAny(): bool
    {
        $user = auth('web')->user();

        return $user instanceof User
            && $user->role === 'admin'
            && $user->is_active
            && parent::canViewAny();
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny()
            && $record->status === 'submitted'
            && parent::canView($record);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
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
            'index' => Pages\ListClientQuestionnaires::route('/'),
            'view' => Pages\ViewClientQuestionnaire::route('/{record}'),
        ];
    }
}
