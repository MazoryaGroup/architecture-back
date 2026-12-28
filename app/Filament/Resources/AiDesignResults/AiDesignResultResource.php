<?php

namespace App\Filament\Resources\AiDesignResults;

use App\Filament\Resources\AiDesignResults\Pages\ListAiDesignResults;
use App\Filament\Resources\AiDesignResults\Pages\ViewAiDesignResult;
use App\Models\AiDesignResult;
use BackedEnum;
use UnitEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Infolists\Components\ImageEntry;

class AiDesignResultResource extends Resource
{
    protected static ?string $model = AiDesignResult::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-photo';

    protected static string|UnitEnum|null $navigationGroup =
        'AI Studio';

    protected static ?string $navigationLabel =
        'Design Results';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas(
                'job',
                fn (Builder $query) =>
                $query->where('status', 'completed')
            );
    }

    public static function table(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('id')
                    ->sortable(),

                TextColumn::make('job.clientProject.title')
                    ->label('Project')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('title')
                    ->searchable(),

                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'analysis' => 'info',
                        'image' => 'warning',
                        'panorama' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('job.provider')
                    ->label('Provider')
                    ->badge(),

                TextColumn::make('width')
                    ->placeholder('—'),

                TextColumn::make('height')
                    ->placeholder('—'),

                TextColumn::make('size_bytes')
                    ->label('Size')
                    ->formatStateUsing(
                        fn ($state) =>
                        $state === null
                            ? '—'
                            : number_format($state / 1024 / 1024, 2)
                            . ' MB'
                    ),

                TextColumn::make('created_at')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])

            ->filters([

                SelectFilter::make('type')
                    ->options([
                        'analysis' => 'Design Analysis',
                        'image' => 'Concept Image',
                        'panorama' => '360° Panorama',
                    ]),
            ])

            ->recordActions([
                ViewAction::make(),
            ])

            ->defaultSort('id', 'desc');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Result Information')
                ->schema([

                    TextEntry::make('id'),

                    TextEntry::make('ai_design_job_id')
                        ->label('Job ID'),

                    TextEntry::make('job.clientProject.title')
                        ->label('Project'),

                    TextEntry::make('title'),

                    TextEntry::make('type')
                        ->badge(),

                    TextEntry::make('job.provider')
                        ->label('Provider')
                        ->badge(),

                    TextEntry::make('job.model')
                        ->label('Model'),

                    TextEntry::make('created_at')
                        ->dateTime('Y/m/d H:i'),

                ])
                ->columns(3)
                ->columnSpanFull(),

            Section::make('Design Brief')
                ->schema([

                    TextEntry::make('concept_name')
                        ->state(fn (AiDesignResult $record) =>
                            data_get($record->result_data, 'concept_name.fa')
                            ?? data_get($record->result_data, 'concept_name.en')
                        )
                        ->columnSpanFull(),

                    TextEntry::make('summary')
                        ->state(fn (AiDesignResult $record) =>
                            data_get($record->result_data, 'summary.fa')
                            ?? data_get($record->result_data, 'summary.en')
                        )
                        ->columnSpanFull(),

                    TextEntry::make('design_style')
                        ->state(fn (AiDesignResult $record) =>
                            data_get($record->result_data, 'design_style.fa')
                            ?? data_get($record->result_data, 'design_style.en')
                        )
                        ->columnSpanFull(),

                ])
                ->visible(
                    fn (AiDesignResult $record) =>
                        $record->type === 'analysis'
                )
                ->columnSpanFull(),
            Section::make('Media Preview')
                ->schema([

                    ImageEntry::make('preview')
                        ->label('Generated Design')
                        ->state(
                            fn (AiDesignResult $record) =>
                            route(
                                'admin.ai-design-results.file',
                                ['result' => $record->id]
                            )
                        )
                        ->imageHeight(360)
                        ->columnSpanFull(),

                    TextEntry::make('full_size')
                        ->label('Original Image')
                        ->state('Open full-size image')
                        ->url(
                            fn (AiDesignResult $record) =>
                            route(
                                'admin.ai-design-results.file',
                                ['result' => $record->id]
                            )
                        )
                        ->openUrlInNewTab()
                        ->columnSpanFull(),

                ])
                ->visible(
                    fn (AiDesignResult $record) =>
                    in_array(
                        $record->type,
                        ['image', 'panorama'],
                        true
                    )
                )
                ->columnSpanFull(),

            Section::make('Media Information')
                ->schema([

                    TextEntry::make('width'),

                    TextEntry::make('height'),

                    TextEntry::make('mime_type'),

                    TextEntry::make('size_bytes')
                        ->label('File Size')
                        ->formatStateUsing(
                            fn ($state) =>
                                number_format($state / 1024 / 1024, 2)
                                . ' MB'
                        ),
                ])
                ->columns(4)
                ->visible(
                    fn (AiDesignResult $record) =>
                    in_array($record->type, ['image', 'panorama'], true)
                )
                ->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiDesignResults::route('/'),
            'view' => ViewAiDesignResult::route('/{record}'),
        ];
    }
}
