<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Herramientas comunes de los seeders `Migracion*` (datos reales de
 * database/data-originales): lectura, catálogos con ids del CSV y reporte.
 */
trait MigraDatosReales
{
    use ReadsCsvData;

    /** @var list<string> */
    protected array $avisos = [];

    protected function carpetaCsv(): string
    {
        return 'data-originales';
    }

    protected function booleano(?string $valor): bool
    {
        return in_array(mb_strtolower($this->cleanCsvValue($valor)), ['true', '1', 'si', 'sí'], true);
    }

    /**
     * Inserta o actualiza un catálogo conservando los ids del CSV, porque los
     * demás CSV se refieren a ellos.
     *
     * @param  list<array<string, mixed>>  $filas
     * @param  list<string>  $columnas  las que se actualizan si el id ya existe
     */
    protected function catalogoConIds(string $tabla, string $clave, array $filas, array $columnas): int
    {
        $ahora = now();
        $filas = array_map(fn (array $fila): array => [...$fila, 'created_at' => $ahora, 'updated_at' => $ahora], $filas);

        if ($filas !== []) {
            DB::table($tabla)->upsert($filas, [$clave], [...$columnas, 'updated_at']);
        }

        $this->ajustarSecuencia($tabla, $clave);

        return count($filas);
    }

    /**
     * Tras insertar con ids explícitos, PostgreSQL debe seguir desde el mayor.
     */
    protected function ajustarSecuencia(string $tabla, string $columna): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("SELECT setval(pg_get_serial_sequence('{$tabla}', '{$columna}'), COALESCE((SELECT MAX({$columna}) FROM {$tabla}), 1))");
    }

    /**
     * @param  Collection<string, string>  $usuarios  email => id
     */
    protected function usuarioDe(Collection $usuarios, ?string $email, string $linea): ?string
    {
        $email = mb_strtolower($this->cleanCsvValue($email));
        $usuarioId = $usuarios->get($email);

        if ($usuarioId === null) {
            $this->avisos[] = "{$linea} omitida: {$email} no existe en Usuarios.csv.";
        }

        return $usuarioId;
    }

    protected function reportarAvisos(): void
    {
        foreach ($this->avisos as $aviso) {
            $this->command?->warn($aviso);
        }
    }
}
