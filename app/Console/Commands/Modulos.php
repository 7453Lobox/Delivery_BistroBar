<?php

namespace App\Console\Commands;

use App\Models\Empresa;
use App\Models\Plan;
use App\Support\Modulos as Catalogo;
use Illuminate\Console\Command;

/**
 * F2-08: muestra los planes y los módulos activos de cada empresa.
 * Cambiar planes y módulos se hará desde el panel del super-admin (F2-11/F2-12);
 * mientras tanto, por consola con --plan, --activar, --bloquear o --restablecer.
 */
class Modulos extends Command
{
    protected $signature = 'crm:modulos
        {empresa? : Subdominio de la empresa (sin él, se listan todas)}
        {--plan= : Cambia el plan de la empresa (clave: basico, profesional, empresarial)}
        {--activar= : Activa un módulo aparte del plan}
        {--bloquear= : Bloquea un módulo aunque el plan lo traiga}
        {--restablecer= : Quita el ajuste: el módulo vuelve a depender del plan}
        {--motivo= : Motivo del ajuste (queda en la bitácora)}';

    protected $description = 'Planes y módulos de las empresas (Laravel Pennant)';

    public function handle(): int
    {
        if (! $this->argument('empresa')) {
            return $this->listar();
        }

        $empresa = Empresa::where('subdominio', $this->argument('empresa'))->first();
        if (! $empresa) {
            $this->error('No hay una empresa con ese subdominio.');

            return self::FAILURE;
        }

        try {
            if ($clave = $this->option('plan')) {
                $plan = Plan::where('clave', $clave)->first() ?? throw new \InvalidArgumentException("No existe el plan «{$clave}».");
                $empresa->cambiarPlan($plan);
                $this->info("Plan cambiado a {$plan->nombre}.");
            }
            foreach (['activar' => 'activarModulo', 'bloquear' => 'bloquearModulo'] as $opcion => $metodo) {
                if ($modulo = $this->option($opcion)) {
                    $empresa->{$metodo}($modulo, $this->option('motivo'));
                    $this->info('Hecho: '.Catalogo::nombre($modulo).'.');
                }
            }
            if ($modulo = $this->option('restablecer')) {
                $empresa->restablecerModulo($modulo);
                $this->info(Catalogo::nombre($modulo).' vuelve a depender del plan.');
            }
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return $this->detalle($empresa->fresh() ?? $empresa);
    }

    private function listar(): int
    {
        $this->table(['Plan', 'Clave', 'Activo', 'Módulos opcionales'], Plan::orderBy('orden')->get()->map(fn (Plan $p) => [
            $p->nombre, $p->clave, $p->activo ? 'sí' : 'no', implode(', ', array_map(Catalogo::nombre(...), $p->modulos())) ?: '—',
        ]));
        $this->table(['Empresa', 'Subdominio', 'Plan', 'Módulos opcionales activos'], Empresa::with('plan')->orderBy('id')->get()->map(fn (Empresa $e) => [
            $e->nombre, $e->subdominio, $e->plan->nombre ?? 'sin plan',
            implode(', ', array_map(Catalogo::nombre(...), array_values(array_diff($e->modulosActivos(), Catalogo::basicos())))) ?: '—',
        ]));
        $this->line('Básicos (siempre activos): '.implode(', ', array_map(Catalogo::nombre(...), Catalogo::basicos())));

        return self::SUCCESS;
    }

    private function detalle(Empresa $empresa): int
    {
        $ajustes = $empresa->ajustesModulos()->get()->keyBy('modulo');
        $enPlan = $empresa->plan?->modulos() ?? [];

        $this->line("{$empresa->nombre} ({$empresa->subdominio}) — plan: ".($empresa->plan->nombre ?? 'sin plan'));
        $this->table(['Módulo', 'Clave', 'Activo', 'Por qué'], array_map(function ($clave) use ($empresa, $ajustes, $enPlan) {
            $ajuste = $ajustes->get($clave);
            $porQue = match (true) {
                Catalogo::esBasico($clave) => 'básico',
                $ajuste !== null => ($ajuste->activo ? 'activado aparte' : 'bloqueado').($ajuste->motivo ? ": {$ajuste->motivo}" : ''),
                in_array($clave, $enPlan, true) => 'del plan',
                default => 'no está en el plan',
            };

            return [Catalogo::nombre($clave), $clave, $empresa->tieneModulo($clave) ? 'sí' : 'no', $porQue];
        }, Catalogo::claves()));

        return self::SUCCESS;
    }
}
