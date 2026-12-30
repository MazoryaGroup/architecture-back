<?php

namespace App\Filament\Resources\ClientReferrals;

use App\Models\ClientReferral;
use App\Filament\Resources\ClientReferrals\Pages\ListClientReferrals;
use App\Filament\Resources\ClientReferrals\Pages\ViewClientReferral;
use App\Filament\Resources\ClientReferrals\Schemas\ClientReferralInfolist;
use App\Filament\Resources\ClientReferrals\Tables\ClientReferralsTable;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ClientReferralResource extends Resource
{
    protected static ?string $model = ClientReferral::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    protected static ?string $navigationLabel = 'Client Referrals';

    public static function infolist(Schema $schema): Schema
    {
        return ClientReferralInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientReferralsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientReferrals::route('/'),
            'view' => ViewClientReferral::route('/{record}'),
        ];
    }
}
