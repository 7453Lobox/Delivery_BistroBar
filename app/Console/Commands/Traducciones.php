<?php

namespace App\Console\Commands;

use App\Support\Traducciones as Textos;
use Illuminate\Console\Command;

/**
 * F3-01: agrega a lang/es.json las claves nuevas de las vistas (con el mismo
 * texto como valor). Con --revisar solo las lista y falla si falta alguna.
 */
class Traducciones extends Command
{
    protected $signature = 'crm:traducciones {--revisar : Solo lista las claves que faltan}';

    protected $description = 'Sincroniza los textos de la interfaz (vistas, código y catálogos) con lang/es.json';

    public function handle(): int
    {
        $faltantes = Textos::faltantes();

        if ($faltantes === []) {
            $this->info('lang/es.json tiene todos los textos de la interfaz.');

            return self::SUCCESS;
        }

        if ($this->option('revisar')) {
            $this->warn(count($faltantes).' textos de la interfaz no están en lang/es.json:');
            foreach ($faltantes as $clave) {
                $this->line('  - '.$clave);
            }

            return self::FAILURE;
        }

        $textos = Textos::leer();
        foreach ($faltantes as $clave) {
            $textos[$clave] = $clave;
        }
        Textos::guardar($textos);
        $this->info(count($faltantes).' textos agregados a lang/es.json.');

        return self::SUCCESS;
    }
}
