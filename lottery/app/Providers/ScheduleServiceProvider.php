<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Console\Commands\RecordSetResult;
use App\Services\SetIndexCrawlerService;
use Illuminate\Console\Scheduling\Schedule;
use App\Console\Commands\FetchSetHolidays;

class ScheduleServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }

    protected function schedule(Schedule $schedule): void
    {

        $timezone = SetIndexCrawlerService::TIMEZONE;

        $schedule->command(RecordSetResult::class)
                 ->timezone($timezone)->dailyAt('12:00')->withoutOverlapping();

        $schedule->command(RecordSetResult::class)
                 ->timezone($timezone)->dailyAt('12:01')->withoutOverlapping();

        $schedule->command(RecordSetResult::class)
                 ->timezone($timezone)->dailyAt('16:00')->withoutOverlapping();

        $schedule->command(RecordSetResult::class)
                 ->timezone($timezone)->dailyAt('16:30')->withoutOverlapping();

        $schedule->command(FetchSetHolidays::class)
             ->timezone(SetIndexCrawlerService::TIMEZONE)
             ->weeklyOn(1, '01:00') // Weekly on Monday at 01:00
             ->withoutOverlapping();
    }
}
