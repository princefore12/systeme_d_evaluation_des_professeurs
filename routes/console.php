<?php

use App\Models\Campagne;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(static fn (): int => Campagne::cloturerCampagnesExpirees())
    ->everyMinute()
    ->name('campagnes:cloturer-expirees');
