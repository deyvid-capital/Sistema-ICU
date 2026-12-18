<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Support;

use CapitalSafi\Shield\Concerns\HasFastPermissionChecks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Permisos de un modelo (usuario) leídos en dos consultas: el catálogo de
 * nombres y los que tiene por sus roles o directamente.
 *
 * Spatie, en cambio, carga y deserializa el catálogo completo con sus roles
 * desde la caché en cada request y luego busca cada permiso recorriendo esa
 * colección. Con ≈500 permisos eso son ≈12 ms de arranque más ≈0,35 ms por
 * cada permiso distinto que se consulta (medido en el Sistema ICU).
 *
 * Seguridad:
 *  - No hay caché entre requests ni entre usuarios: el resultado vive en la
 *    instancia del modelo ({@see HasFastPermissionChecks}).
 *  - {@see $generation} solo es un contador: cambia cuando Spatie olvida su
 *    caché (se editó un rol o un permiso) y obliga a releer. No guarda datos.
 *  - Con equipos (`permission.teams`) o permisos comodín no se usa: esos casos
 *    los resuelve Spatie como siempre ({@see isSupported()}).
 */
final class PermissionSnapshot
{
    private static int $generation = 0;

    /**
     * @param  array<string, array<string, true>>  $catalog  guard => nombre => true
     * @param  array<string, array<string, true>>  $granted  guard => nombre => true
     */
    private function __construct(
        public readonly array $catalog,
        public readonly array $granted,
        public readonly int $generationAtLoad,
    ) {}

    public static function isSupported(): bool
    {
        return ! config('permission.teams', false)
            && ! config('permission.enable_wildcard_permission', false);
    }

    public static function generation(): int
    {
        return self::$generation;
    }

    /**
     * Invalida los permisos ya cargados en todas las instancias de este proceso.
     */
    public static function invalidateAll(): void
    {
        self::$generation++;
    }

    public static function for(Model $model): self
    {
        $tables = config('permission.table_names');
        $columns = config('permission.column_names');
        $permissionKey = $columns['permission_pivot_key'] ?? 'permission_id';
        $roleKey = $columns['role_pivot_key'] ?? 'role_id';
        $morphKey = $columns['model_morph_key'] ?? 'model_id';
        $permissions = $tables['permissions'];
        $permissionModel = app(config('permission.models.permission'));
        $connection = DB::connection($permissionModel->getConnectionName());
        $primaryKey = $permissionModel->getKeyName();

        $generation = self::$generation;

        $catalog = [];

        foreach ($connection->table($permissions)->select(['name', 'guard_name'])->cursor() as $row) {
            $catalog[$row->guard_name][$row->name] = true;
        }

        $viaRoles = $connection->table($tables['role_has_permissions'])
            ->join($tables['model_has_roles'], "{$tables['model_has_roles']}.{$roleKey}", '=', "{$tables['role_has_permissions']}.{$roleKey}")
            ->where("{$tables['model_has_roles']}.model_type", $model->getMorphClass())
            ->where("{$tables['model_has_roles']}.{$morphKey}", $model->getKey())
            ->select("{$tables['role_has_permissions']}.{$permissionKey}");

        $direct = $connection->table($tables['model_has_permissions'])
            ->where('model_type', $model->getMorphClass())
            ->where($morphKey, $model->getKey())
            ->select($permissionKey);

        $granted = [];

        $rows = $connection->table($permissions)
            ->select(['name', 'guard_name'])
            ->whereIn($primaryKey, $viaRoles->union($direct))
            ->get();

        foreach ($rows as $row) {
            $granted[$row->guard_name][$row->name] = true;
        }

        return new self($catalog, $granted, $generation);
    }

    public function isStale(): bool
    {
        return $this->generationAtLoad !== self::$generation;
    }

    public function exists(string $name, string $guard): bool
    {
        return isset($this->catalog[$guard][$name]);
    }

    public function grants(string $name, string $guard): bool
    {
        return isset($this->granted[$guard][$name]);
    }
}
