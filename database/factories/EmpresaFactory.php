<?php

namespace Database\Factories;

use App\Models\Empresa;
use App\Models\Plan;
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
            // Todos los módulos, como la empresa inicial: las pruebas que no tratan
            // de módulos no deben toparse con uno apagado.
            'plan_id' => fn () => Plan::where('clave', 'empresarial')->value('id'),
        ];
    }

    /** Con el plan de esa clave (basico, profesional, empresarial). */
    public function conPlan(string $clave): static
    {
        return $this->state(['plan_id' => fn () => Plan::where('clave', $clave)->value('id')]);
    }

    /** Sin plan: solo los módulos básicos. */
    public function sinPlan(): static
    {
        return $this->state(['plan_id' => null]);
    }

    public function suspendida(): static
    {
        return $this->state(['estado' => 'suspendida']);
    }
}
