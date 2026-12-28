<?php

namespace App\Filament\Resources\SubscriptionPlans\Schemas;

use App\Models\SubscriptionPlan;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class SubscriptionPlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                TextInput::make('title_fa')
                    ->label('Persian Title')
                    ->required()
                    ->maxLength(255),

                TextInput::make('title_en')
                    ->label('English Title')
                    ->required()
                    ->maxLength(255),

                TextInput::make('slug')
                    ->required()
                    ->maxLength(100)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true),

                Select::make('type')
                    ->label('Subscription Type')
                    ->options(SubscriptionPlan::TYPES)
                    ->default('paid')
                    ->required()
                    ->native(false)
                    ->live(),

                /*
                |--------------------------------------------------------------------------
                | Price
                |--------------------------------------------------------------------------
                */

                TextInput::make('price_rial')
                    ->label('Price')
                    ->suffix('تومان')
                    ->integer()
                    ->required()
                    ->default(0)

                    ->minValue(
                        fn (Get $get): int =>
                        $get('type') === 'trial' ? 0 : 1
                    )

                    ->maxValue(
                        fn (Get $get): int =>
                        $get('type') === 'trial'
                            ? 0
                            : 900719925474099
                    )

                    ->formatStateUsing(
                        fn ($state): int =>
                        intdiv((int) $state, 10)
                    )

                    ->dehydrateStateUsing(
                        fn ($state): int =>
                            (int) $state * 10
                    )

                    ->helperText(
                        'Enter 0 for the free trial.'
                    ),

                TextInput::make('duration_days')
                    ->label('Subscription Duration')
                    ->suffix('Days')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(3650)
                    ->default(30)
                    ->required(),

                /*
                |--------------------------------------------------------------------------
                | AI Quotas
                |--------------------------------------------------------------------------
                */

                TextInput::make('analysis_limit')
                    ->label('AI Analysis Limit')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(1000000)
                    ->default(0)
                    ->required(),

                TextInput::make('image_limit')
                    ->label('AI Image Limit')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(1000000)
                    ->default(0)
                    ->required(),

                TextInput::make('panorama_limit')
                    ->label('360° Panorama Limit')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(1000000)
                    ->default(0)
                    ->required()

                    ->helperText(
                        'Shared between Text2Pano and Image2Pano.'
                    )

                    ->rule(
                        fn (Get $get): Closure =>
                        function (
                            string $attribute,
                            mixed $value,
                            Closure $fail
                        ) use ($get) {

                            if (
                                (int) $get('analysis_limit') === 0
                                && (int) $get('image_limit') === 0
                                && (int) $value === 0
                            ) {

                                $fail(
                                    'At least one AI quota must be greater than zero.'
                                );
                            }
                        }
                    ),

                TextInput::make('sort_order')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535)
                    ->default(0),

                /*
                |--------------------------------------------------------------------------
                | Descriptions
                |--------------------------------------------------------------------------
                */

                Textarea::make('description_fa')
                    ->label('Persian Description')
                    ->rows(4),

                Textarea::make('description_en')
                    ->label('English Description')
                    ->rows(4),

                /*
                |--------------------------------------------------------------------------
                | Subscription Status
                |--------------------------------------------------------------------------
                */

                Toggle::make('is_active')
                    ->label('Active')
                    ->default(false)
                    ->columnSpanFull()

                    ->rule(
                        fn (
                            Get $get,
                            ?SubscriptionPlan $record
                        ): Closure =>
                        function (
                            string $attribute,
                            mixed $value,
                            Closure $fail
                        ) use ($get, $record) {

                            if (
                                !$value ||
                                $get('type') !== 'trial'
                            ) {
                                return;
                            }

                            $query = SubscriptionPlan::query()
                                ->trial()
                                ->active();

                            if ($record) {

                                $query->where(
                                    'id',
                                    '!=',
                                    $record->id
                                );
                            }

                            if ($query->exists()) {

                                $fail(
                                    'Only one free trial plan can be active.'
                                );
                            }
                        }
                    ),

            ])
            ->columns(2);
    }
}
