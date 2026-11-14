<?php

use Illuminate\Support\Facades\Schedule;

/*
| Deletes identification documents once the administrator-configured
| retention deadline has passed. Requires the standard Laravel cron entry:
| * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('uwaka:purge-expired-documents --force')->dailyAt('02:00')->withoutOverlapping();
