<?php

namespace App\Filament\Resources\ClientReferralRewards\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientReferralRewardInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Reward information')
                ->schema([

                    TextEntry::make('id'),

                    TextEntry::make('client.name')
                        ->label('Client'),

                    TextEntry::make('milestone.title_en')
                        ->label('Milestone'),

                    TextEntry::make('required_referrals')
                        ->label('Required referrals'),

                    TextEntry::make('qualified_referral_count')
                        ->label('Successful referrals at qualification'),

                    TextEntry::make('created_at')
                        ->dateTime(),

                ])->columns(2),

            Section::make('AI credits')
                ->schema([

                    TextEntry::make('analysis_reward'),

                    TextEntry::make('image_reward'),

                    TextEntry::make('panorama_reward'),

                    TextEntry::make('quota_status')
                        ->badge(),

                    TextEntry::make('reward_subscription_id')
                        ->placeholder('—'),

                    TextEntry::make('quota_granted_at')
                        ->dateTime()
                        ->placeholder('—'),

                ])->columns(2),

            Section::make('Subscription discount')
                ->schema([

                    TextEntry::make('discount_percent')
                        ->suffix('%'),

                    TextEntry::make('discount_status')
                        ->badge(),

                    TextEntry::make('discount_order_id')
                        ->placeholder('—'),

                    TextEntry::make('discount_reserved_at')
                        ->dateTime()
                        ->placeholder('—'),

                    TextEntry::make('discount_redeemed_at')
                        ->dateTime()
                        ->placeholder('—'),

                ])->columns(2),

        ])->columns(1);
    }
}
