<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\AiUsageDashboard;
use App\Services\AI\AiDesignUsageReportService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AiUsageStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected ?string $heading = 'AI Usage';

    protected ?string $description =
        'Requests created in the last 24 hours.';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return AiUsageDashboard::canAccess();
    }

    protected function getStats(): array
    {
        abort_unless(static::canView(), 403);

        $data = app(
            AiDesignUsageReportService::class
        )->last24Hours();

        $costs = [];

        foreach ($data['costs'] as $currency => $amount) {

            $costs[] = $currency . ' ' . $amount;
        }

        $costLabel = count($costs)
            ? implode(' / ', $costs)
            : 'Not recorded';

        return [

            Stat::make(
                'Total Requests',
                $data['total']
            )
                ->description('Last 24 hours')
                ->color('primary'),

            Stat::make(
                'Completed',
                $data['completed']
            )
                ->color('success'),

            Stat::make(
                'Active Jobs',
                $data['active']
            )
                ->description('Queued and processing')
                ->color('warning'),

            Stat::make(
                'Failed Jobs',
                $data['failed']
            )
                ->color('danger'),

            Stat::make(
                'Analysis',
                $data['analysis']
            )
                ->description('Completed analyses')
                ->color('info'),

            Stat::make(
                'Images',
                $data['image']
            )
                ->description('Completed concept images'),

            Stat::make(
                '360° Panoramas',
                $data['panorama']
            )
                ->description('Completed virtual tours')
                ->color('success'),

            Stat::make(
                'OpenAI Tokens',
                $data['openai_tokens'] === null
                    ? 'Not reported'
                    : number_format($data['openai_tokens'])
            )
                ->description(
                    $data['token_reported_jobs']
                    . ' of '
                    . $data['openai_completed']
                    . ' completed OpenAI jobs reporting usage'
                ),

            Stat::make(
                'Skybox Credits',
                $data['skybox_credits'] ?? 'Not reported'
            )
                ->description(
                    $data['credit_reported_jobs']
                    . ' jobs reporting credits'
                ),

            Stat::make(
                'Recorded Cost',
                $costLabel
            )
                ->description(
                    $data['jobs_without_cost']
                    . ' requests without recorded cost'
                )
                ->color(
                    $data['jobs_without_cost'] > 0
                        ? 'warning'
                        : 'gray'
                ),
        ];
    }
}
