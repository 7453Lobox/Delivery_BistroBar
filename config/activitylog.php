<?php

use App\Models\Actividad;

return [

    // Activa o desactiva la bitácora (ACTIVITY_LOGGER_ENABLED=false solo para pruebas)
    'enabled' => env('ACTIVITY_LOGGER_ENABLED', true),

    // Depuración automática: se borran los registros con más de 365 días
    // (php artisan activitylog:clean, programado a diario en routes/console.php)
    'delete_records_older_than_days' => (int) env('BITACORA_DIAS_RETENCION', 365),

    'default_log_name' => 'general',

    'default_auth_driver' => null,

    // Mostrar el registro afectado aunque haya sido eliminado (borrado suave)
    'subject_returns_soft_deleted_models' => true,

    // Modelo propio con IP, origen y huella encadenada
    'activity_model' => Actividad::class,

    'table_name' => env('ACTIVITY_LOGGER_TABLE_NAME', 'activity_log'),

    'database_connection' => env('ACTIVITY_LOGGER_DB_CONNECTION'),
];
