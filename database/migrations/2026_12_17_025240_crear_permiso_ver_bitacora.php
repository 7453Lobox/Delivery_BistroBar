<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permiso para ver la bitácora: super-admin y admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permiso = Permission::firstOrCreate(['name' => 'ver bitacora', 'guard_name' => 'web']);

        foreach (['super-admin', 'admin'] as $rol) {
            Role::where('name', $rol)->first()?->givePermissionTo($permiso);
        }
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::where('name', 'ver bitacora')->delete();
    }
};
