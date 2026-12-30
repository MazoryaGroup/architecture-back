<?php

namespace App\Filament\Resources\ClientReferrals\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientReferralInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Referral details')
                ->schema([
                    TextEntry::make('referrer.name')->label('Referrer'),

                    TextEntry::make('referred.name')->label('Referred client'),

                    TextEntry::make('referralCode.code')
                        ->label('Referral code')
                        ->copyable(),

                    TextEntry::make('status')->badge(),

                    TextEntry::make('created_at')->dateTime(),

                    TextEntry::make('qualified_at')->dateTime(),

                    TextEntry::make('rewarded_at')->dateTime(),

                    TextEntry::make('skip_reason'),
                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make('Reward details')
                ->schema([
                    TextEntry::make('analysis_reward'),
                    TextEntry::make('image_reward'),
                    TextEntry::make('panorama_reward'),

                    TextEntry::make('qualifyingOrder.public_id')
                        ->label('Qualifying order')
                        ->copyable(),

                    TextEntry::make('reward_subscription_id')
                        ->label('Reward subscription'),
                ])
                ->columns(2)
                ->columnSpanFull(),

        ]);
    }
}
