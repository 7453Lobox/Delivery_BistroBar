<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F1-06: usuarios invitados por correo. invitado_at = invitación pendiente
 * (se envió y la persona todavía no ha entrado); vuelve a NULL al entrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('invitado_at')->nullable()->after('google_vinculado_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('invitado_at');
        });
    }
};
