<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('blog:publish-scheduled')->everyMinute();

// Weekly automatic DGDA medicine price rerun & removed-medicine check
Schedule::command('medicines:dgda-rerun')->weekly();
