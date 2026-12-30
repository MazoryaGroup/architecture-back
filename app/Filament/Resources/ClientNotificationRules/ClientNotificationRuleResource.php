<?php


namespace App\Filament\Resources\ClientNotificationRules;

use App\Filament\Resources\ClientNotificationRules\Pages\ListClientNotificationRules;
use App\Filament\Resources\ClientNotificationRules\Pages\EditClientNotificationRule;
use App\Models\ClientNotificationRule;
use BackedEnum;
use UnitEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Model;

class ClientNotificationRuleResource extends Resource
{
    protected static ?string $model =
        ClientNotificationRule::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-adjustments-horizontal';

    protected static string|UnitEnum|null $navigationGroup =
        'Notifications';

    protected static ?string $navigationLabel =
        'Notification Rules';

    protected static ?string $modelLabel =
        'Notification Rule';

    protected static ?string $pluralModelLabel =
        'Notification Rules';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute =
        'event_code';

    public const EVENTS = [
        'welcome' => 'Welcome',
        'subscription_purchased' => 'Subscription Purchased',
        'subscription_changed' => 'Subscription Changed',
        'subscription_expiring' => 'Subscription Expiring',
        'ai_analysis_completed' => 'AI Analysis Completed',
        'ai_image_completed' => 'AI Image Completed',
        'referral_rewarded' => 'Referral Rewarded',
        'consultation_confirmed' => 'Consultation Confirmed',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Event Information')
                ->schema([

                    TextInput::make('event_code')
                        ->label('Event Code')
                        ->disabled()
                        ->dehydrated(false),

                ])
                ->columnSpanFull(),

            Section::make('Notification Channels')
                ->schema([

                    Toggle::make('email_enabled')
                        ->label('Email Notifications')
                        ->helperText(
                            'Enable email notifications for this event.'
                        ),

                    Toggle::make('sms_enabled')
                        ->label('SMS Notifications')
                        ->live()
                        ->helperText(
                            'Enable SMS notifications for this event.'
                        ),

                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make('SMS Templates')
                ->schema([

                    TextInput::make('sms_template_id_fa')
                        ->label('Persian Template ID')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(4294967295)
                        ->required(
                            fn(Get $get): bool => (bool)$get('sms_enabled')
                        )
                        ->helperText(
                            'SMS.ir Persian template identifier.'
                        ),

                    TextInput::make('sms_template_id_en')
                        ->label('English Template ID')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(4294967295)
                        ->required(
                            fn(Get $get): bool => (bool)$get('sms_enabled')
                        )
                        ->helperText(
                            'SMS.ir English template identifier.'
                        ),

                ])
                ->columns(2)
                ->columnSpanFull(),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('event_code')
                    ->label('Event')
                    ->formatStateUsing(
                        fn(string $state): string => self::EVENTS[$state] ?? $state
                    )
                    ->searchable()
                    ->wrap(),

                IconColumn::make('email_enabled')
                    ->label('Email')
                    ->boolean(),

                IconColumn::make('sms_enabled')
                    ->label('SMS')
                    ->boolean(),

                TextColumn::make('sms_template_id_fa')
                    ->label('FA Template')
                    ->placeholder('Not configured'),

                TextColumn::make('sms_template_id_en')
                    ->label('EN Template')
                    ->placeholder('Not configured'),

                TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

            ])
            ->filters([

                TernaryFilter::make('email_enabled')
                    ->label('Email Status'),

                TernaryFilter::make('sms_enabled')
                    ->label('SMS Status'),

            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('id', 'asc');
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
            'index' => ListClientNotificationRules::route('/'),
            'edit' => EditClientNotificationRule::route('/{record}/edit'),
        ];
    }
}
