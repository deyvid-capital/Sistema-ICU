<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * `ManageSecurity:User` (toda la página Seguridad) se divide en un permiso por pestaña.
 * Los roles que lo tenían reciben todos los nuevos salvo Roles, que antes solo veía
 * super_admin; super_admin recibe los seis.
 */
return new class extends Migration
{
    private const ANTERIOR = 'ManageSecurity:User';

    private const ROLES = 'ManageRoles:User';

    /**
     * @var list<string>
     */
    private const NUEVOS = [
        'ManageAccess:User',
        self::ROLES,
        'ManageTwoFactor:User',
        'ManageSessions:User',
        'ManageFortitoken:User',
        'ManageNotifications:User',
    ];

    public function up(): void
    {
        $nuevos = collect(self::NUEVOS)->mapWithKeys(fn (string $nombre): array => [
            $nombre => Permission::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']),
        ]);

        $superAdmin = config('filament-shield.super_admin.name', 'super_admin');

        Role::query()->where('guard_name', 'web')->where('name', $superAdmin)->first()
            ?->givePermissionTo($nuevos->values()->all());

        $anterior = Permission::query()->where('name', self::ANTERIOR)->where('guard_name', 'web')->first();

        if ($anterior !== null) {
            $sinRoles = $nuevos->except(self::ROLES)->values()->all();

            Role::query()
                ->whereHas('permissions', fn ($query) => $query->whereKey($anterior->getKey()))
                ->get()
                ->each(fn (Role $role): Role => $role->givePermissionTo($sinRoles));

            $anterior->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $anterior = Permission::firstOrCreate(['name' => self::ANTERIOR, 'guard_name' => 'web']);

        $nuevos = Permission::query()->where('guard_name', 'web')->whereIn('name', self::NUEVOS)->get();

        Role::query()
            ->whereHas('permissions', fn ($query) => $query->whereKey($nuevos->modelKeys()))
            ->get()
            ->each(fn (Role $role): Role => $role->givePermissionTo($anterior));

        $nuevos->each(fn (Permission $permiso): ?bool => $permiso->delete());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
