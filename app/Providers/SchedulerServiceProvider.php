<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;

class SchedulerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);

            // جدول أسبوعي
            $schedule->command('db:weekly-backup')->weekly()->withoutOverlapping();
            // $schedule->command('db:weekly-backup')->everyMinute()->withoutOverlapping();

        });
    }
}
