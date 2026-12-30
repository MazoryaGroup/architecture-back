<?php


namespace App\Filament\Resources\ClientNotificationDeliveries;

use App\Filament\Resources\ClientNotificationDeliveries\Pages\ListClientNotificationDeliveries;
use App\Filament\Resources\ClientNotificationDeliveries\Pages\ViewClientNotificationDelivery;
use App\Filament\Resources\ClientNotificationRules\ClientNotificationRuleResource;
use App\Models\ClientNotificationDelivery;
use BackedEnum;
use UnitEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Model;

class ClientNotificationDeliveryResource extends Resource
{
    protected static ?string $model =
        ClientNotificationDelivery::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-inbox-stack';

    protected static string|UnitEnum|null $navigationGroup =
        'Notifications';

    protected static ?string $navigationLabel =
        'Notification Deliveries';

    protected static ?string $modelLabel =
        'Notification Delivery';

    protected static ?string $pluralModelLabel =
        'Notification Deliveries';

    protected static ?int $navigationSort = 2;

    public const STATUSES = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'accepted' => 'Accepted',
        'failed' => 'Failed',
        'skipped' => 'Skipped',
        'uncertain' => 'Uncertain',
        'simulated' => 'Simulated',
    ];

    public static function statusColor(
        string $status
    ): string
    {

        return match ($status) {
            'pending' => 'gray',
            'processing' => 'info',
            'accepted' => 'success',
            'failed' => 'danger',
            'uncertain' => 'warning',
            'simulated' => 'info',
            'skipped' => 'gray',
            default => 'gray',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('client.name')
                    ->label('Client')
                    ->searchable()
                    ->placeholder('Unknown client'),

                TextColumn::make('event_code')
                    ->label('Event')
                    ->formatStateUsing(
                        fn(string $state): string => ClientNotificationRuleResource::EVENTS[$state]
                            ?? $state
                    )
                    ->wrap()
                    ->searchable(),

                TextColumn::make('channel')
                    ->badge()
                    ->color(
                        fn(string $state): string => $state === 'email' ? 'info' : 'success'
                    ),

                TextColumn::make('locale')
                    ->label('Language')
                    ->badge()
                    ->formatStateUsing(
                        fn(string $state): string => strtoupper($state)
                    ),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(
                        fn(string $state): string => self::STATUSES[$state] ?? $state
                    )
                    ->color(
                        fn(string $state): string => self::statusColor($state)
                    ),

                TextColumn::make('attempts')
                    ->sortable(),

                TextColumn::make('error_code')
                    ->label('Error')
                    ->placeholder('—')
                    ->wrap(),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

                TextColumn::make('completed_at')
                    ->label('Completed At')
                    ->dateTime('Y/m/d H:i')
                    ->placeholder('—')
                    ->sortable(),

            ])
            ->filters([

                SelectFilter::make('event_code')
                    ->label('Event')
                    ->options(
                        ClientNotificationRuleResource::EVENTS
                    ),

                SelectFilter::make('channel')
                    ->options([
                        'email' => 'Email',
                        'sms' => 'SMS',
                    ]),

                SelectFilter::make('status')
                    ->options(self::STATUSES),

                SelectFilter::make('locale')
                    ->label('Language')
                    ->options([
                        'fa' => 'Persian',
                        'en' => 'English',
                    ]),

            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading(
                'No notification deliveries yet'
            );
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Delivery Information')
                ->schema([

                    TextEntry::make('id')
                        ->label('Delivery ID'),

                    TextEntry::make('client_id')
                        ->label('Client ID'),

                    TextEntry::make('client.name')
                        ->label('Client'),

                    TextEntry::make('event_code')
                        ->label('Event'),

                    TextEntry::make('channel')
                        ->badge(),

                    TextEntry::make('locale')
                        ->label('Language')
                        ->badge(),

                ])
                ->columns(3)
                ->columnSpanFull(),

            Section::make('Processing Information')
                ->schema([

                    TextEntry::make('status')
                        ->badge()
                        ->color(
                            fn(string $state): string => self::statusColor($state)
                        ),

                    TextEntry::make('attempts'),

                    TextEntry::make('error_code')
                        ->label('Error Code')
                        ->placeholder('No error'),

                    TextEntry::make('created_at')
                        ->dateTime('Y/m/d H:i'),

                    TextEntry::make('available_at')
                        ->dateTime('Y/m/d H:i')
                        ->placeholder('—'),

                    TextEntry::make('claimed_at')
                        ->dateTime('Y/m/d H:i')
                        ->placeholder('—'),

                    TextEntry::make('completed_at')
                        ->dateTime('Y/m/d H:i')
                        ->placeholder('—'),

                ])
                ->columns(3)
                ->columnSpanFull(),

        ]);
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
            'index' =>
                ListClientNotificationDeliveries::route('/'),

            'view' =>
                ViewClientNotificationDelivery::route('/{record}'),
        ];
    }
}
