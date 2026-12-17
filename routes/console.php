<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Tareas programadas. En el servidor se activan con un cron cada minuto:
|   * * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1
*/

// Backups (F1-22): copia diaria de la base y los archivos subidos, cifrada si
// BACKUP_ARCHIVE_PASSWORD está definida; limpieza de copias viejas y monitoreo.
Schedule::command('backup:clean')->dailyAt('01:00')->onOneServer();
Schedule::command('backup:run')->dailyAt('01:30')->onOneServer();
Schedule::command('backup:monitor')->dailyAt('07:00')->onOneServer();

// Bitácora (F1-21): depura registros más antiguos que BITACORA_DIAS_RETENCION (365 por defecto)
Schedule::command('activitylog:clean')->dailyAt('02:30')->onOneServer();
