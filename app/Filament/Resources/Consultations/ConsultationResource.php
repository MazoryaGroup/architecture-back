<?php

namespace App\Filament\Resources\Consultations;

use App\Filament\Resources\Consultations\Pages\ManageConsultations;
use App\Models\Client;
use App\Models\ClientProject;
use App\Models\Consultation;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsultationResource extends Resource
{
    protected static ?string $model = Consultation::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Consultations';

    protected static ?string $recordTitleAttribute = 'subject';

    protected static ?int $navigationSort = 9;

    /*
    |--------------------------------------------------------------------------
    | Form
    |--------------------------------------------------------------------------
    */

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Select::make('client_id')
                ->label('Client')
                ->options(fn () => Client::orderBy('name')
                    ->get()
                    ->mapWithKeys(fn (Client $client) => [
                        $client->id =>
                            $client->name . ' — ' . $client->email,
                    ])->all()
                )
                ->searchable()
                ->live()
                ->afterStateUpdated(fn (Set $set) =>
                $set('client_project_id', null)
                )
                ->rules(['exists:clients,id'])
                ->disabledOn('edit')
                ->required(),

            Select::make('client_project_id')
                ->label('Client Project')
                ->options(function (
                    Get $get,
                    ?Consultation $record
                ): array {

                    $clientId = $record?->client_id
                        ?? $get('client_id');

                    if (!$clientId) {
                        return [];
                    }

                    return ClientProject::where(
                        'client_id',
                        $clientId
                    )->pluck('title', 'id')->all();
                })
                ->searchable(),

            Select::make('service_id')
                ->label('Service')
                ->options(fn () => Service::orderBy('slug')
                    ->pluck('slug', 'id')->all()
                )
                ->rules(['nullable', 'exists:services,id'])
                ->searchable(),

            TextInput::make('subject')
                ->label('Subject')
                ->required()
                ->maxLength(255),

            Textarea::make('message')
                ->label('Client Message')
                ->rows(4)
                ->maxLength(10000)
                ->columnSpanFull(),

            DateTimePicker::make('preferred_at')
                ->label('تاریخ پیشنهادی مشتری')
                ->jalali()
                ->seconds(false),

            Select::make('status')
                ->options(Consultation::STATUSES)
                ->default('pending')
                ->required()
                ->live(),

            DateTimePicker::make('scheduled_at')
                ->label('تاریخ و ساعت مشاوره')
                ->jalali()
                ->seconds(false)
                ->required(fn (Get $get) =>
                in_array($get('status'), [
                    'confirmed',
                    'completed',
                ], true)
                ),

            TextInput::make('duration_minutes')
                ->label('Duration')
                ->integer()
                ->minValue(5)
                ->maxValue(240)
                ->default(30)
                ->suffix('min')
                ->required(fn (Get $get) =>
                in_array($get('status'), [
                    'confirmed',
                    'completed',
                ], true)
                ),

            Select::make('meeting_type')
                ->label('Meeting Type')
                ->options(Consultation::MEETING_TYPES)
                ->required(fn (Get $get) =>
                in_array($get('status'), [
                    'confirmed',
                    'completed',
                ], true)
                ),

            Textarea::make('meeting_details')
                ->label('Meeting Details')
                ->helperText('Meeting link, address or instructions.')
                ->rows(3)
                ->maxLength(2000)
                ->columnSpanFull(),

            Textarea::make('admin_note')
                ->label('Private Admin Note')
                ->helperText('Not visible to the client.')
                ->rows(4)
                ->maxLength(5000)
                ->columnSpanFull(),

        ])->columns(2);
    }

    /*
    |--------------------------------------------------------------------------
    | Save Consultation
    |--------------------------------------------------------------------------
    */

    public static function saveConsultation(
        Consultation $consultation,
        array $data
    ): Consultation {

        $clientId = $consultation->exists
            ? $consultation->client_id
            : $data['client_id'];

        $projectId = $data['client_project_id'] ?? null;

        if (
            $projectId &&
            !ClientProject::where('client_id', $clientId)
                ->whereKey($projectId)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'client_project_id' => [
                    'The selected project does not belong to this client.'
                ],
            ]);
        }

        $consultation->fill(Arr::only($data, [
            'client_project_id',
            'service_id',
            'subject',
            'message',
            'preferred_at',
        ]));

        if (!$consultation->exists) {
            $consultation->client_id = $clientId;
        }

        $consultation->forceFill(Arr::only($data, [
            'status',
            'scheduled_at',
            'duration_minutes',
            'meeting_type',
            'meeting_details',
            'admin_note',
        ]));

        $consultation->save();

        return $consultation;
    }

    /*
    |--------------------------------------------------------------------------
    | Schedule Action
    |--------------------------------------------------------------------------
    */

    protected static function scheduleAction(): Action
    {
        return Action::make('schedule')
            ->label('Schedule')
            ->icon('heroicon-o-calendar-days')
            ->color('success')

            ->visible(fn (Consultation $record) =>
            in_array($record->status, [
                'pending',
                'confirmed',
            ], true)
            )

            ->modalHeading('Schedule Consultation')
            ->modalSubmitActionLabel('Confirm Consultation')

            ->fillForm(fn (Consultation $record): array => [

                'scheduled_at' => $record->scheduled_at,

                'duration_minutes' =>
                    $record->duration_minutes ?? 30,

                'meeting_type' => $record->meeting_type,

                'meeting_details' => $record->meeting_details,

            ])

            ->schema([

                DateTimePicker::make('scheduled_at')
                    ->label('تاریخ و ساعت مشاوره')
                    ->jalali()
                    ->seconds(false)
                    ->minDate(now())
                    ->required(),

                TextInput::make('duration_minutes')
                    ->label('Duration')
                    ->integer()
                    ->minValue(5)
                    ->maxValue(240)
                    ->suffix('min')
                    ->required(),

                Select::make('meeting_type')
                    ->label('Meeting Type')
                    ->options(Consultation::MEETING_TYPES)
                    ->required(),

                Textarea::make('meeting_details')
                    ->label('Meeting Details')
                    ->maxLength(2000)
                    ->rows(4),

            ])

            ->action(function (
                Consultation $record,
                array $data
            ): void {

                $updated = DB::transaction(function () use (
                    $record,
                    $data
                ) {

                    $consultation = Consultation::query()
                        ->lockForUpdate()
                        ->findOrFail($record->id);

                    if (!in_array($consultation->status, [
                        'pending',
                        'confirmed',
                    ], true)) {
                        return false;
                    }

                    $consultation->forceFill([

                        'scheduled_at' => $data['scheduled_at'],

                        'duration_minutes' =>
                            $data['duration_minutes'],

                        'meeting_type' => $data['meeting_type'],

                        'meeting_details' =>
                            $data['meeting_details'] ?? null,

                        'status' => 'confirmed',

                    ])->save();

                    return true;
                });

                if ($updated) {

                    Notification::make()
                        ->title('Consultation confirmed successfully')
                        ->success()
                        ->send();

                } else {

                    Notification::make()
                        ->title('Consultation cannot be scheduled')
                        ->danger()
                        ->send();
                }
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Query
    |--------------------------------------------------------------------------
    */

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'client',
                'clientProject',
                'service',
            ]);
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

                TextColumn::make('subject')
                    ->label('Subject')
                    ->searchable(),

                TextColumn::make('client.name')
                    ->label('Client')
                    ->searchable(),

                TextColumn::make('clientProject.title')
                    ->label('Project')
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) =>
                        Consultation::STATUSES[$state]
                        ?? $state
                    )
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning',
                        'confirmed' => 'info',
                        'completed' => 'success',
                        'cancelled', 'rejected' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('meeting_type')
                    ->label('Meeting Type')
                    ->badge()
                    ->formatStateUsing(fn ($state) =>
                        Consultation::MEETING_TYPES[$state]
                        ?? $state
                    ),

                TextColumn::make('preferred_at')
                    ->label('تاریخ پیشنهادی')
                    ->jalaliDateTime()
                    ->placeholder('—'),

                TextColumn::make('scheduled_at')
                    ->label('تاریخ مشاوره')
                    ->jalaliDateTime()
                    ->sortable()
                    ->placeholder('Not Scheduled'),

                TextColumn::make('duration_minutes')
                    ->label('Duration')
                    ->suffix(' min'),

                TextColumn::make('created_at')
                    ->label('تاریخ درخواست')
                    ->jalaliDateTime()
                    ->sortable(),

            ])

            ->filters([

                SelectFilter::make('status')
                    ->options(Consultation::STATUSES),

                SelectFilter::make('meeting_type')
                    ->options(Consultation::MEETING_TYPES),

            ])

            ->recordActions([

                static::scheduleAction(),

                EditAction::make()
                    ->label('Manage')

                    ->mutateRecordDataUsing(function (
                        array $data,
                        Consultation $record
                    ): array {

                        $data['admin_note'] =
                            $record->admin_note;

                        return $data;
                    })

                    ->using(function (
                        Consultation $record,
                        array $data
                    ): Consultation {

                        return static::saveConsultation(
                            $record,
                            $data
                        );
                    }),

            ])

            ->defaultSort('created_at', 'desc');
    }

    /*
    |--------------------------------------------------------------------------
    | Navigation Badge
    |--------------------------------------------------------------------------
    */

    public static function getNavigationBadge(): ?string
    {
        $count = Consultation::where(
            'status',
            'pending'
        )->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor():
    string|array|null
    {
        return 'warning';
    }

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    */

    public static function getPages(): array
    {
        return [
            'index' => ManageConsultations::route('/'),
        ];
    }
}
