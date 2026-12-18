<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F1-12: los tokens de la API creados antes no tenían vencimiento.
 * Se les da el plazo normal (API_TOKEN_DIAS) desde hoy, para no dejar
 * a nadie sin acceso de golpe, pero que ninguno quede para siempre.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('personal_access_tokens')
            ->whereNull('expires_at')
            ->update(['expires_at' => now()->addDays(max(1, (int) config('auth.api_token_dias', 30)))]);
    }

    public function down(): void
    {
        // No se puede saber cuáles no tenían fecha; se dejan como están.
    }
};
