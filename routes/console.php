<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sprints: cada hora cierra los vencidos y abre el siguiente. En producción requiere
// el cron "* * * * * php artisan schedule:run" (o "php artisan schedule:work").
Schedule::command('arena:rollover-sprints')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer()
    ->onFailure(fn () => Log::error('Falló arena:rollover-sprints: revisar errores reportados por área.'));

// Avisos (bloque A): entrega próxima y vencida, una vez al día.
Schedule::command('arena:notify-due-tasks')
    ->dailyAt('08:00')
    ->withoutOverlapping()
    ->onOneServer();
