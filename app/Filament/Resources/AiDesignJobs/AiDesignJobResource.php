<?php

namespace App\Filament\Resources\AiDesignJobs;

use App\Filament\Resources\AiDesignJobs\Pages\ListAiDesignJobs;
use App\Filament\Resources\AiDesignJobs\Pages\ViewAiDesignJob;
use App\Models\AiDesignJob;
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

class AiDesignJobResource extends Resource
{
    protected static ?string $model = AiDesignJob::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-cpu-chip';

    protected static string|UnitEnum|null $navigationGroup =
        'AI Studio';

    protected static ?string $navigationLabel =
        'Design Jobs';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('clientProject.title')
                    ->label('Project')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'analysis' => 'info',
                        'image' => 'warning',
                        'panorama' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('provider')
                    ->badge(),

                TextColumn::make('model')
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'queued' => 'gray',
                        'processing' => 'warning',
                        'completed' => 'success',
                        'failed' => 'danger',
                        'cancelled' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('attempts')
                    ->sortable(),

                TextColumn::make('results_count')
                    ->counts('results')
                    ->label('Results'),

                TextColumn::make('created_at')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

                TextColumn::make('completed_at')
                    ->dateTime('Y/m/d H:i')
                    ->placeholder('—')
                    ->toggleable(),
            ])

            ->filters([

                SelectFilter::make('type')
                    ->options([
                        'analysis' => 'Analysis',
                        'image' => 'Concept Image',
                        'panorama' => '360° Panorama',
                    ]),

                SelectFilter::make('status')
                    ->options([
                        'queued' => 'Queued',
                        'processing' => 'Processing',
                        'completed' => 'Completed',
                        'failed' => 'Failed',
                        'cancelled' => 'Cancelled',
                    ]),

                SelectFilter::make('provider')
                    ->options([
                        'openai' => 'OpenAI',
                        'skybox' => 'Skybox AI',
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

            Section::make('Job Information')
                ->schema([

                    TextEntry::make('id')
                        ->label('Job ID'),

                    TextEntry::make('clientProject.title')
                        ->label('Project'),

                    TextEntry::make('client_project_id'),

                    TextEntry::make('parent_job_id')
                        ->placeholder('—'),

                    TextEntry::make('type')
                        ->badge(),

                    TextEntry::make('provider')
                        ->badge(),

                    TextEntry::make('model')
                        ->placeholder('—'),

                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'queued' => 'gray',
                            'processing' => 'warning',
                            'completed' => 'success',
                            'failed' => 'danger',
                            'cancelled' => 'gray',
                            default => 'gray',
                        }),

                    TextEntry::make('attempts'),

                    TextEntry::make('provider_job_id')
                        ->label('Provider Job ID')
                        ->placeholder('—'),

                ])
                ->columns(3)
                ->columnSpanFull(),

            Section::make('Processing Timeline')
                ->schema([

                    TextEntry::make('created_at')
                        ->dateTime('Y/m/d H:i:s'),

                    TextEntry::make('started_at')
                        ->dateTime('Y/m/d H:i:s')
                        ->placeholder('Not started'),

                    TextEntry::make('completed_at')
                        ->dateTime('Y/m/d H:i:s')
                        ->placeholder('Not completed'),

                    TextEntry::make('error_code')
                        ->placeholder('No error'),

                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiDesignJobs::route('/'),
            'view' => ViewAiDesignJob::route('/{record}'),
        ];
    }
}
