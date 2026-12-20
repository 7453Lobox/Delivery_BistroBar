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

// Cola (F4-08): correos y avisos. Sin Supervisor en el servidor, el mismo cron
// del scheduler arranca un trabajador cada minuto que procesa lo pendiente y
// termina. Los trabajos que fallan 3 veces quedan en failed_jobs (php artisan queue:failed).
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    // El candado vence a los 5 minutos: si un trabajador se corta (deploy, reinicio)
    // no deja la cola detenida 24 horas.
    ->everyMinute()->withoutOverlapping(5)->onOneServer();
Schedule::command('queue:prune-failed --hours=720')->dailyAt('03:00')->onOneServer();

// Bitácora (F1-21): depura registros más antiguos que BITACORA_DIAS_RETENCION (365 por defecto)
// F1-12: borra los tokens de la API vencidos hace más de un día
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('03:30')->onOneServer();

Schedule::command('activitylog:clean')->dailyAt('02:30')->onOneServer();
