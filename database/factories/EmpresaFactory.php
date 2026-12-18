<?php

namespace Database\Factories;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empresa>
 */
class EmpresaFactory extends Factory
{
    protected $model = Empresa::class;

    public function definition(): array
    {
        $nombre = fake()->unique()->company();

        return [
            'nombre' => $nombre,
            'subdominio' => 'emp-'.fake()->unique()->bothify('????####'),
            'pais' => 'CO',
            'moneda' => 'COP',
            'zona_horaria' => 'America/Bogota',
            'idioma' => 'es-CO',
            'estado' => 'activa',
            'plan' => 'basico',
        ];
    }

    public function suspendida(): static
    {
        return $this->state(['estado' => 'suspendida']);
    }
}
