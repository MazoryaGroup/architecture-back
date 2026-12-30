<?php

namespace App\Filament\Resources\ReferralMilestones\Schemas;

use App\Models\ReferralMilestone;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReferralMilestoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Milestone information')
                ->schema([

                    TextInput::make('title_fa')
                        ->label('Persian title')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('title_en')
                        ->label('English title')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('required_referrals')
                        ->label('Required successful referrals')
                        ->required()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(1000000)
                        ->unique(ignoreRecord: true)
                        ->disabled(
                            fn (?ReferralMilestone $record): bool =>
                                $record !== null
                        )
                        ->helperText(
                            'The threshold cannot be changed after creation.'
                        ),

                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(false),

                ])->columns(2),

            Section::make('AI credit rewards')
                ->schema([

                    TextInput::make('analysis_reward')
                        ->label('Design analyses')
                        ->integer()
                        ->required()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->default(0),

                    TextInput::make('image_reward')
                        ->label('Design images')
                        ->integer()
                        ->required()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->default(0),

                    TextInput::make('panorama_reward')
                        ->label('360 panoramas')
                        ->integer()
                        ->required()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->default(0),

                ])->columns(3),

            Section::make('Subscription discount')
                ->schema([

                    TextInput::make('discount_percent')
                        ->label('Discount percentage')
                        ->integer()
                        ->required()
                        ->minValue(0)
                        ->maxValue(99)
                        ->default(0)
                        ->suffix('%')
                        ->helperText(
                            'Zero disables the discount for this milestone.'
                        ),

                ]),

        ])->columns(1);
    }
}
