<?php

namespace App\Filament\Resources\ClientReferralRewards;

use App\Filament\Resources\ClientReferralRewards\Pages\ListClientReferralRewards;
use App\Filament\Resources\ClientReferralRewards\Pages\ViewClientReferralReward;
use App\Filament\Resources\ClientReferralRewards\Schemas\ClientReferralRewardInfolist;
use App\Filament\Resources\ClientReferralRewards\Tables\ClientReferralRewardsTable;
use App\Models\ClientReferralReward;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;

class ClientReferralRewardResource extends Resource
{
    protected static ?string $model = ClientReferralReward::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup =
        'Finance';

    protected static ?string $navigationLabel =
        'Client Referral Rewards';

    protected static ?int $navigationSort = 23;

    public static function infolist(Schema $schema): Schema
    {
        return ClientReferralRewardInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientReferralRewardsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientReferralRewards::route('/'),
            'view' => ViewClientReferralReward::route('/{record}'),
        ];
    }
}
