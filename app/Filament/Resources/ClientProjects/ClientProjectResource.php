<?php

namespace App\Filament\Resources\ClientProjects;

use App\Filament\Resources\ClientProjects\Pages\ManageClientProjects;
use App\Models\Client;
use App\Models\ClientProject;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class ClientProjectResource extends Resource
{
    protected static ?string $model = ClientProject::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-folder-open';

    protected static ?string $navigationLabel = 'Client Projects';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Select::make('client_id')
                ->label('Client')
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array =>
                Client::query()
                    ->where(function ($query) use ($search) {
                        $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->limit(50)
                    ->get()
                    ->mapWithKeys(fn (Client $client) => [
                        $client->id =>
                            $client->name . ' — ' . $client->email
                    ])
                    ->all()
                )
                ->getOptionLabelUsing(function ($value): ?string {

                    $client = Client::find($value);

                    return $client
                        ? $client->name . ' — ' . $client->email
                        : null;
                })
                ->rules(['exists:clients,id'])
                ->disabledOn('edit')
                ->required(),

            Select::make('service_id')
                ->label('Service')
                ->options(fn () =>
                Service::orderBy('slug')
                    ->pluck('slug', 'id')
                    ->toArray()
                )
                ->rules(['exists:services,id'])
                ->searchable(),

            TextInput::make('title')
                ->label('Project Title')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            Textarea::make('description')
                ->label('Project Description')
                ->rows(5)
                ->maxLength(10000)
                ->columnSpanFull(),

            Select::make('status')
                ->options(ClientProject::STATUSES)
                ->default('draft')
                ->required(),

            TextInput::make('progress')
                ->label('Progress')
                ->integer()
                ->minValue(0)
                ->maxValue(100)
                ->suffix('%')
                ->default(0)
                ->required(),

        ])->columns(2);
    }

    /*
    |--------------------------------------------------------------------------
    | Save Project
    |--------------------------------------------------------------------------
    */

    public static function saveProject(
        ClientProject $project,
        array $data
    ): ClientProject {

        // اطلاعات عمومی پروژه
        $project->fill(Arr::only($data, [
            'title',
            'description',
            'service_id',
        ]));

        // مالک پروژه فقط هنگام ایجاد تعیین می‌شود
        if (!$project->exists) {
            $project->client_id = $data['client_id'];
        }

        // وضعیت پروژه
        $project->status = $data['status'];

        $project->progress = match ($project->status) {
            'draft', 'submitted' => 0,
            'completed' => 100,
            default => (int) $data['progress'],
        };

        // ثبت زمان شروع
        if (
            in_array($project->status, [
                'in_progress',
                'review',
                'completed',
            ], true)
            && !$project->started_at
        ) {
            $project->started_at = now();
        }

        // ثبت زمان تکمیل
        if ($project->status === 'completed') {

            $project->completed_at =
                $project->completed_at ?? now();

        } else {

            $project->completed_at = null;
        }

        $project->save();

        return $project;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['client', 'service']);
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

                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Project')
                    ->searchable(),

                TextColumn::make('client.name')
                    ->label('Client')
                    ->searchable(),

                TextColumn::make('service.slug')
                    ->label('Service')
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) =>
                        ClientProject::STATUSES[$state] ?? $state
                    )
                    ->color(fn ($state) => match ($state) {
                        'draft' => 'gray',
                        'submitted' => 'info',
                        'in_progress' => 'warning',
                        'review' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('progress')
                    ->suffix('%')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('Y/m/d')
                    ->sortable(),

            ])
            ->filters([

                SelectFilter::make('status')
                    ->options(ClientProject::STATUSES),

            ])
            ->recordActions([

                EditAction::make()
                    ->using(function (
                        ClientProject $record,
                        array $data
                    ): ClientProject {

                        return static::saveProject(
                            $record,
                            $data
                        );
                    }),

            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageClientProjects::route('/'),
        ];
    }
}
