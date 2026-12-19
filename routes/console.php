<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('kitty:refresh-status')->dailyAt('01:10');

Schedule::command('queue:work --stop-when-empty --max-time=55')
    ->everyMinute()
    ->withoutOverlapping()
    ->when(fn () => config('queue.default') !== 'sync');
