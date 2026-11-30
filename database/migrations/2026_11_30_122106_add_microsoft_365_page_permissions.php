<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos de las páginas de Configuración → Microsoft 365 (conexión) y
 * Sincronización de licencias (corridas). `shield:generate` los crea al sembrar;
 * aquí se crean en una base existente y se conceden a super_admin.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const PERMISOS = ['View:Microsoft365', 'View:SincronizacionLicencias'];

    public function up(): void
    {
        $permisos = array_map(
            fn (string $nombre): Permission => Permission::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']),
            self::PERMISOS,
        );

        Role::query()
            ->where('name', config('filament-shield.super_admin.name', 'super_admin'))
            ->where('guard_name', 'web')
            ->first()
            ?->givePermissionTo($permisos);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', self::PERMISOS)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
