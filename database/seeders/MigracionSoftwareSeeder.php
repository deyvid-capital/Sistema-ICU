<?php

namespace Database\Seeders;

use App\Models\CategoriaSoftware;
use App\Models\SoftwareUsuario;
use App\Models\User;
use Database\Seeders\Concerns\ReadsCsvData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Paso 2 de la migración de datos reales (database/data-originales): categorías
 * de software, software y el software asignado a cada usuario.
 *
 * - Las categorías se buscan por `codigo`, que coincide con CategoriasSoftware:
 *   así el PDF de alta/baja y la Matriz de perfiles ubican cada programa.
 * - Conserva los ids del software, porque software_usuarios.csv los usa.
 * - Requiere el paso 1 (usuarios). Lo que no se puede vincular se omite y se reporta.
 *
 * Es idempotente: se puede volver a correr sin duplicar.
 */
class MigracionSoftwareSeeder extends Seeder
{
    use ReadsCsvData;
    use WithoutModelEvents;

    /** @var list<string> */
    private array $avisos = [];

    protected function carpetaCsv(): string
    {
        return 'data-originales';
    }

    public function run(): void
    {
        DB::transaction(function (): void {
            $categorias = $this->migrarCategorias();
            $software = $this->migrarSoftware($categorias);
            $asignaciones = $this->migrarSoftwareDeUsuarios();

            $this->command?->info('Categorías: '.count($categorias)." · Software: {$software} · Software de usuarios: {$asignaciones}");
        });

        foreach ($this->avisos as $aviso) {
            $this->command?->warn($aviso);
        }
    }

    /**
     * @return array<int, int> id de la categoría en el CSV => id en la base
     */
    private function migrarCategorias(): array
    {
        $ids = [];

        foreach ($this->rowsFromCsv('categorias_software.csv') as $fila) {
            if (blank($fila['id_categoria'])) {
                continue;
            }

            $categoria = CategoriaSoftware::query()->updateOrCreate(
                ['codigo' => $fila['codigo']],
                ['nombre' => $fila['nombre']],
            );

            if ($categoria->enum() === null) {
                $this->avisos[] = "La categoría «{$fila['codigo']}» no está en CategoriasSoftware: no aparecerá en el PDF de alta/baja.";
            }

            $ids[(int) $fila['id_categoria']] = $categoria->getKey();
        }

        $this->ajustarSecuencia('categorias_software', 'id_categoria');

        return $ids;
    }

    /**
     * @param  array<int, int>  $categorias
     */
    private function migrarSoftware(array $categorias): int
    {
        $filas = [];

        foreach ($this->rowsFromCsv('software.csv') as $n => $fila) {
            if (blank($fila['id_software'])) {
                continue;
            }

            $categoriaId = $categorias[(int) $fila['categoria_id']] ?? null;

            if ($categoriaId === null) {
                $this->avisos[] = 'software.csv L'.($n + 2)." («{$fila['nombre_software']}»): la categoría {$fila['categoria_id']} no existe; queda sin categoría.";
            }

            $filas[] = [
                'id_software' => (int) $fila['id_software'],
                'categoria_id' => $categoriaId,
                'nombre_software' => $fila['nombre_software'],
                'estado' => $this->booleano($fila['estado']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('softwares')->upsert($filas, ['id_software'], ['categoria_id', 'nombre_software', 'estado', 'updated_at']);
        $this->ajustarSecuencia('softwares', 'id_software');

        return count($filas);
    }

    private function migrarSoftwareDeUsuarios(): int
    {
        $usuarios = User::query()->pluck('id', 'email');
        $software = DB::table('softwares')->pluck('id_software')->flip();
        $total = 0;

        foreach ($this->rowsFromCsv('software_usuarios.csv') as $n => $fila) {
            $email = mb_strtolower($fila['email_usuario'] ?? '');

            if ($email === '') {
                continue;
            }

            $linea = 'software_usuarios.csv L'.($n + 2);
            $usuarioId = $usuarios->get($email);

            if ($usuarioId === null) {
                $this->avisos[] = "{$linea} omitida: {$email} no existe en Usuarios.csv.";

                continue;
            }

            if (! $software->has((int) $fila['id_software'])) {
                $this->avisos[] = "{$linea} omitida: el software {$fila['id_software']} no existe.";

                continue;
            }

            SoftwareUsuario::query()->updateOrCreate(
                ['usuario_id' => $usuarioId, 'id_software' => (int) $fila['id_software']],
                ['estado' => $this->booleano($fila['estado'])],
            );

            $total++;
        }

        return $total;
    }

    private function booleano(?string $valor): bool
    {
        return in_array(mb_strtolower($this->cleanCsvValue($valor)), ['true', '1', 'si', 'sí'], true);
    }

    /**
     * Tras insertar con ids explícitos, PostgreSQL debe seguir desde el mayor.
     */
    private function ajustarSecuencia(string $tabla, string $columna): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("SELECT setval(pg_get_serial_sequence('{$tabla}', '{$columna}'), COALESCE((SELECT MAX({$columna}) FROM {$tabla}), 1))");
    }
}
