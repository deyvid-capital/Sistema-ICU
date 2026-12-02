<?php

namespace Tests\Feature\Informes\Concerns;

use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Ayudas comunes de las pruebas del Centro de Informes: usuarios con permisos
 * concretos (super_admin no se salta Shield), personas de alta o de baja y
 * lectura del CSV descargado.
 */
trait PreparaInformes
{
    /**
     * Persona con un rol propio que tiene solo estos permisos (el panel exige
     * al menos un rol para entrar).
     *
     * @param  list<string>  $permisos
     */
    protected function usuarioCon(array $permisos): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rol = Role::create(['name' => 'informes_'.Str::lower(Str::random(8)), 'guard_name' => 'web']);
        $rol->givePermissionTo(array_map(
            fn (string $permiso): Permission => Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']),
            $permisos,
        ));

        $usuario = User::factory()->create();
        $usuario->assignRole($rol);

        return $usuario;
    }

    /**
     * @param  list<string>  $permisos
     */
    protected function entrarCon(array $permisos): User
    {
        $usuario = $this->usuarioCon($permisos);

        $this->actingAs($usuario);

        return $usuario;
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    protected function personaActiva(array $atributos = [], ?CarbonInterface $alta = null): User
    {
        $persona = User::factory()->create($atributos);

        Movimiento::factory()->alta()->create([
            'usuario_id' => $persona->id,
            'cargo_id' => $persona->id_cargo,
            'fecha' => $alta ?? now()->subYear(),
        ]);

        return $persona;
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    protected function personaDeBaja(array $atributos = []): User
    {
        $persona = $this->personaActiva($atributos, now()->subYears(2));

        Movimiento::factory()->baja()->create([
            'usuario_id' => $persona->id,
            'cargo_id' => $persona->id_cargo,
            'fecha' => now()->subMonth(),
        ]);

        return $persona;
    }

    protected function accionDescargarCsv(): TestAction
    {
        return TestAction::make('descargarCsv')->table();
    }

    /**
     * Pulsa «Descargar CSV» y devuelve el archivo: nombre, contenido crudo y
     * filas ya separadas (la primera es la cabecera).
     *
     * @return array{nombre: string, contenido: string, filas: list<list<string>>}
     */
    protected function descargarCsv(Testable $componente): array
    {
        $descarga = $componente->callAction($this->accionDescargarCsv())->effects['download'] ?? null;

        $this->assertNotNull($descarga, 'La acción no produjo ninguna descarga.');

        $contenido = base64_decode($descarga['content']);

        return [
            'nombre' => $descarga['name'],
            'contenido' => $contenido,
            'filas' => $this->leerCsv($contenido),
        ];
    }

    /**
     * @return list<list<string>>
     */
    protected function leerCsv(string $contenido): array
    {
        $flujo = fopen('php://memory', 'r+');
        fwrite($flujo, preg_replace('/^\xEF\xBB\xBF/', '', $contenido));
        rewind($flujo);

        $filas = [];

        while (($fila = fgetcsv($flujo, separator: ';', escape: '')) !== false) {
            $filas[] = $fila;
        }

        fclose($flujo);

        return $filas;
    }
}
