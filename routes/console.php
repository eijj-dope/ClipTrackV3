<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every day at 5 PM (Asia/Manila) remind the clients who have a confirmed appointment tomorrow.
// To run the scheduler while testing:  php artisan schedule:work
Schedule::command('appointments:remind')->dailyAt('17:00');
