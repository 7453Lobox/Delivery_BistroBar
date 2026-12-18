<?php

namespace Tests;

use App\Models\Empresa;
use App\Support\EmpresaActual;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // F2-03: sin usuario conectado, lo que creen las pruebas es de la empresa
        // inicial (la crea la migración). Las pruebas de aislamiento crean otras.
        if (Schema::hasTable('empresas')) {
            EmpresaActual::porDefecto(Empresa::query()->orderBy('id')->value('id'));
        }
    }
}
