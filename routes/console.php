<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Roz subah aakhri 7 din dobara laaye jate hain (Google data baad mein update ho sakta hai)
\Illuminate\Support\Facades\Schedule::command('app:sync-websites --days=7')
    ->dailyAt('06:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();
