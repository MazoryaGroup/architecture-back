<?php

namespace App\Filament\Resources\ReferralMilestones;

use App\Filament\Resources\ReferralMilestones\Pages\CreateReferralMilestone;
use App\Filament\Resources\ReferralMilestones\Pages\EditReferralMilestone;
use App\Filament\Resources\ReferralMilestones\Pages\ListReferralMilestones;
use App\Filament\Resources\ReferralMilestones\Schemas\ReferralMilestoneForm;
use App\Filament\Resources\ReferralMilestones\Tables\ReferralMilestonesTable;
use App\Models\ReferralMilestone;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;

class ReferralMilestoneResource extends Resource
{
    protected static ?string $model = ReferralMilestone::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup =
        'Finance';

    protected static ?string $navigationLabel =
        'Referral Milestones';

    protected static ?string $recordTitleAttribute = 'title_en';

    protected static ?int $navigationSort = 21;

    public static function form(Schema $schema): Schema
    {
        return ReferralMilestoneForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReferralMilestonesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReferralMilestones::route('/'),
            'create' => CreateReferralMilestone::route('/create'),
            'edit' => EditReferralMilestone::route('/{record}/edit'),
        ];
    }
}
