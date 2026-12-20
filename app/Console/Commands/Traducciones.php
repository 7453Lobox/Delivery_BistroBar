<?php

namespace App\Console\Commands;

use App\Support\Traducciones as Textos;
use Illuminate\Console\Command;

/**
 * F3-01: agrega a lang/es.json las claves nuevas (con el mismo texto como valor)
 * y regenera las variantes por país (F3-02). Con --revisar solo lista las que
 * faltan y falla si falta alguna.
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
            $this->variantes();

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
        $this->variantes();

        return self::SUCCESS;
    }

    /** F3-02: es_CO, es_MX y es_ES salen de es.json con las palabras de cada país. */
    private function variantes(): void
    {
        if ($this->option('revisar')) {
            return;
        }
        foreach (Textos::generarVariantes() as $locale => $cantidad) {
            $this->line("lang/{$locale}.json: {$cantidad} textos propios del país.");
        }
    }
}
