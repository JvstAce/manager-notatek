<?php

use Illuminate\Support\Facades\Schedule;

/*
| Harmonogram zadań (kontener K-02 Scheduler). Uruchamiany przez cron co minutę:
|   * * * * * cd /var/www/manager-notatek && php artisan schedule:run >> /dev/null 2>&1
| reminders:dispatch (RF-13, co 15 min) zostanie dodany w wersji 2.0.
*/

Schedule::command('audit:prune')->dailyAt('02:30')->withoutOverlapping();
