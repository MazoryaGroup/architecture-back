<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('chat:close-inactive')->everyMinute();
        // هماهنگ‌سازی با گوگل هر 15 دقیقه یک‌بار به صورت خودکار
        $schedule->command('app:sync-google-calendar')->everyFifteenMinutes();

        // دستور یادآوری که قبلاً نوشتیم
        $schedule->command('app:send-daily-reminders')->dailyAt('22:00');

        $schedule->command('ai:poll-skybox')
            ->everyMinute()
            ->withoutOverlapping(2);
        $schedule->command('subscriptions:expire')
            ->everyMinute()
            ->withoutOverlapping(10);

        $schedule->command('ai:settle-quotas')
            ->everyMinute()
            ->withoutOverlapping(10);
        $schedule->command('referrals:settle --limit=100')
            ->everyMinute()
            ->withoutOverlapping(10);

        $schedule->command('referrals:release-discounts --limit=100')
            ->everyMinute()
            ->withoutOverlapping(10);
        /*
|--------------------------------------------------------------------------
| Recover Subscription Payments
|--------------------------------------------------------------------------
*/

        $schedule->command(
            'payments:reconcile --execute --limit=10'
        )

            ->everyFiveMinutes()

            ->withoutOverlapping(30)

            ->runInBackground()

            ->when(fn () =>
                config('services.zarinpal.recovery_enabled') === true
            );
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }

}
