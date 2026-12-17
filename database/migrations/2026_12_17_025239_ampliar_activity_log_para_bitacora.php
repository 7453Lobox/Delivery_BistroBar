<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campos extra de la bitácora (F1-21): desde dónde se hizo el cambio y la
 * huella encadenada que permite detectar si alguien alteró los registros.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->string('ip', 45)->nullable()->after('properties');
            $table->string('user_agent', 255)->nullable()->after('ip');
            $table->string('origen', 20)->nullable()->after('user_agent'); // web, api, consola
            $table->string('url', 255)->nullable()->after('origen');
            $table->char('hash_anterior', 64)->nullable()->after('url');
            $table->char('hash', 64)->nullable()->after('hash_anterior');

            $table->index('created_at');
            $table->index('event');
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['event']);
            $table->dropColumn(['ip', 'user_agent', 'origen', 'url', 'hash_anterior', 'hash']);
        });
    }
};
