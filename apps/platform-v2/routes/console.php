<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment('Buat sistem pesantren yang sederhana untuk digunakan.');
})->purpose('Tampilkan kutipan inspiratif');

Schedule::command('donations:generate-recurring')->dailyAt('09:00')->withoutOverlapping();
