<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AiUsageStats;
use App\Models\AiDesignJob;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Dashboard;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class AiUsageDashboard extends Dashboard
{
    protected static string $routePath = 'ai-usage';

    protected static ?string $title = 'AI Usage Dashboard';

    protected static ?string $navigationLabel = 'Usage & Credits';

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup =
        'AI Studio';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        $user = auth('web')->user();

        return $user instanceof User
            && $user->role === 'admin'
            && (bool) $user->is_active
            && Gate::forUser($user)->allows(
                'viewAny',
                AiDesignJob::class
            );
    }

    public function getWidgets(): array
    {
        return [
            AiUsageStats::class,
        ];
    }
}
