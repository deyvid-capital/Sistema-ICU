<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Las opciones personales del menú de usuario pasan a tener permiso propio.
 * Para que nadie pierda lo que ya usaba, los roles existentes reciben Mi perfil,
 * Mi apariencia, Mi firma digital y Guía; Apariencia del panel queda solo para
 * super_admin, que era el único que la veía. Los roles nuevos empiezan sin ninguno.
 */
return new class extends Migration
{
    private const APARIENCIA_PANEL = 'Manage:AparienciaPanel';

    /**
     * @var list<string>
     */
    private const PERSONALES = [
        'View:MiPerfil',
        'View:MiApariencia',
        'View:MiFirmaDigital',
        'View:GuiaUsuario',
    ];

    public function up(): void
    {
        $personales = collect(self::PERSONALES)
            ->map(fn (string $nombre): Permission => Permission::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']));
        $aparienciaPanel = Permission::firstOrCreate(['name' => self::APARIENCIA_PANEL, 'guard_name' => 'web']);

        $superAdmin = config('filament-shield.super_admin.name', 'super_admin');

        Role::query()->where('guard_name', 'web')->get()->each(function (Role $role) use ($personales, $aparienciaPanel, $superAdmin): void {
            $role->givePermissionTo($personales->all());

            if ($role->name === $superAdmin) {
                $role->givePermissionTo($aparienciaPanel);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', [...self::PERSONALES, self::APARIENCIA_PANEL])
            ->get()
            ->each(fn (Permission $permiso): ?bool => $permiso->delete());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
