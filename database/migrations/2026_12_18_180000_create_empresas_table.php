<?php

use App\Support\Subdominio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * F2-01: tabla de empresas (inquilinos del SaaS).
 *
 * Crea además la empresa inicial con los datos que ya hay en Configuración,
 * para que F2-02 le asigne todos los registros actuales.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('nombre', 120);
            $table->string('subdominio', 63)->unique();
            $table->char('pais', 2)->default('CO');          // ISO 3166-1 alfa-2
            $table->char('moneda', 3)->default('COP');       // ISO 4217
            $table->string('zona_horaria', 64)->default('America/Bogota'); // IANA
            $table->string('idioma', 10)->default('es-CO'); // BCP 47
            $table->string('logo')->nullable();             // ruta en el disco public
            $table->string('estado', 20)->default('activa')->index();
            $table->string('plan', 30)->default('basico');  // F2-08 lo conecta con la tabla planes
            $table->timestamps();
        });

        $nombre = DB::table('configuraciones')->where('clave', 'empresa_nombre')->value('valor');
        $nombre = is_string($nombre) && trim($nombre) !== '' ? trim($nombre) : 'Empresa principal';

        DB::table('empresas')->insert([
            'ulid' => (string) Str::ulid(),
            'nombre' => Str::limit($nombre, 120, ''),
            'subdominio' => $this->subdominioInicial($nombre),
            'pais' => 'CO',
            'moneda' => 'COP',
            'zona_horaria' => 'America/Bogota',
            'idioma' => 'es-CO',
            'estado' => 'activa',
            'plan' => 'basico',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }

    /** Primer nivel del dominio actual (delibistro.xatrix.co → delibistro), o el nombre. */
    private function subdominioInicial(string $nombre): string
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $etiqueta = strtolower(explode('.', $host)[0]);

        if (substr_count($host, '.') >= 2 && Subdominio::esValido($etiqueta)) {
            return $etiqueta;
        }

        return Subdominio::desdeNombre($nombre);
    }
};
