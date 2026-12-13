<?php

namespace Tests\Feature\Filament;

use App\Enums\PermisoSeguridadUsuario;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ManageUserSeguridad;
use App\Filament\Resources\Users\UserResource;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\Movimiento;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * El formulario del usuario ya no registra movimientos ni pide contraseña:
 * los movimientos se hacen solo en su módulo y la contraseña va en Seguridad.
 */
class UsuarioContrasenaYMovimientosTest extends TestCase
{
    use RefreshDatabase;

    private const CONTRASENA_VALIDA = 'Segura2026x';

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        UserResource::skipAuthorization(false);

        Artisan::call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
            '--option' => 'permissions',
            '--ignore-existing-policies' => true,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web'])
            ->syncPermissions(Permission::query()->get());

        $this->superAdmin = User::factory()->conRol('super_admin')->create();
        $this->actingAs($this->superAdmin);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
    }

    /**
     * @param  list<string>  $permisos
     */
    private function usuarioCon(array $permisos): User
    {
        $role = Role::findOrCreate('rol-'.md5(implode(',', $permisos)), 'web');
        $role->syncPermissions(['ViewAny:User', 'View:User', 'Update:User', ...$permisos]);

        return User::factory()->create()->assignRole($role);
    }

    /**
     * @return array{nombres: string, apellidos: string, telefono: string, id_area: int, id_cargo: int}
     */
    private function datosMinimos(): array
    {
        $area = Area::factory()->create();
        $cargo = Cargo::factory()->create(['area_id' => $area->id_area]);

        return [
            'nombres' => 'Lucía',
            'apellidos' => 'Rojas',
            'telefono' => '7000-0001',
            'id_area' => $area->id_area,
            'id_cargo' => $cargo->id_cargo,
        ];
    }

    public function test_crear_un_usuario_no_registra_movimiento(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([...$this->datosMinimos(), 'email' => 'lucia@example.com'])
            ->call('create')
            ->assertHasNoFormErrors();

        $usuario = User::query()->where('email', 'lucia@example.com')->sole();

        $this->assertSame(0, Movimiento::query()->where('usuario_id', $usuario->id)->count());
        $this->assertNull($usuario->password);
    }

    public function test_el_correo_es_opcional(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([...$this->datosMinimos(), 'email' => ''])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(User::class, ['nombres' => 'Lucía', 'email' => null]);
    }

    public function test_dos_usuarios_pueden_quedar_sin_correo(): void
    {
        User::factory()->create(['email' => null]);

        Livewire::test(CreateUser::class)
            ->fillForm([...$this->datosMinimos(), 'email' => null])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, User::query()->whereNull('email')->count());
    }

    public function test_el_formulario_del_usuario_no_tiene_contrasena_ni_alta_baja(): void
    {
        $usuario = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $usuario->id])
            ->assertFormFieldDoesNotExist('password')
            ->assertFormFieldDoesNotExist('movimientoActual');

        Livewire::test(CreateUser::class)
            ->assertFormFieldDoesNotExist('password');
    }

    public function test_editar_un_usuario_no_registra_movimiento(): void
    {
        $usuario = User::factory()->create($this->datosMinimos());
        Movimiento::factory()->alta()->create([
            'usuario_id' => $usuario->id,
            'cargo_id' => $usuario->id_cargo,
            'fecha' => '2026-01-10',
        ]);

        Livewire::test(EditUser::class, ['record' => $usuario->id])
            ->fillForm(['nombres' => 'Otro nombre'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(1, Movimiento::query()->where('usuario_id', $usuario->id)->count());
        $this->assertTrue($usuario->refresh()->estaDeAlta());
    }

    public function test_la_contrasena_se_asigna_en_seguridad(): void
    {
        $objetivo = User::factory()->create(['password' => null]);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->fillForm([
                'password' => self::CONTRASENA_VALIDA,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertSet('data.password', null);

        $this->assertTrue(Hash::check(self::CONTRASENA_VALIDA, $objetivo->refresh()->password));
    }

    public function test_dejarla_vacia_conserva_la_contrasena_actual(): void
    {
        $objetivo = User::factory()->create(['password' => 'Anterior2026x']);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->fillForm(['requiere_2fa' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('Anterior2026x', $objetivo->refresh()->password));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function contrasenasDebiles(): array
    {
        return [
            'corta' => ['Ab12cd'],
            'sin números' => ['SoloLetrasAqui'],
            'sin letras' => ['1234567890'],
            'sin mayúsculas' => ['minusculas2026'],
        ];
    }

    #[DataProvider('contrasenasDebiles')]
    public function test_rechaza_contrasenas_debiles(string $contrasena): void
    {
        $objetivo = User::factory()->create(['password' => null]);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->fillForm([
                'password' => $contrasena,
            ])
            ->call('save')
            ->assertHasFormErrors(['password']);

        $this->assertNull($objetivo->refresh()->password);
    }

    public function test_hay_un_solo_campo_y_las_recomendaciones_van_en_un_icono(): void
    {
        $objetivo = User::factory()->create(['password' => null]);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->assertFormFieldExists('password')
            ->assertFormFieldDoesNotExist('password_confirmation')
            ->mountAction(TestAction::make('recomendacionesContrasena')->schemaComponent('password'))
            ->assertActionMounted(TestAction::make('recomendacionesContrasena')->schemaComponent('password'))
            ->assertMountedActionModalSee('Alfanumérica: letras y números.');
    }

    public function test_sin_permiso_de_acceso_no_ve_ni_cambia_la_contrasena(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Notificaciones->value]);
        $objetivo = User::factory()->create(['password' => 'Anterior2026x']);

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->assertDontSee('Alfanumérica: letras y números.')
            ->set('data.password', self::CONTRASENA_VALIDA)
            ->call('save');

        $this->assertTrue(Hash::check('Anterior2026x', $objetivo->refresh()->password));
    }

    public function test_quien_no_es_super_admin_no_cambia_la_contrasena_de_un_super_admin(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Acceso->value]);
        $otroSuperAdmin = User::factory()->conRol('super_admin')->create(['password' => 'Anterior2026x']);

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $otroSuperAdmin->id])
            ->assertFormFieldIsDisabled('password')
            ->set('data.password', self::CONTRASENA_VALIDA)
            ->call('save');

        $this->assertTrue(Hash::check('Anterior2026x', $otroSuperAdmin->refresh()->password));
    }

    public function test_quien_no_es_super_admin_cambia_la_de_un_usuario_comun(): void
    {
        $actor = $this->usuarioCon([PermisoSeguridadUsuario::Acceso->value]);
        $objetivo = User::factory()->create(['password' => null]);

        $this->actingAs($actor);

        Livewire::test(ManageUserSeguridad::class, ['record' => $objetivo->id])
            ->fillForm([
                'password' => self::CONTRASENA_VALIDA,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check(self::CONTRASENA_VALIDA, $objetivo->refresh()->password));
    }

    public function test_la_propia_contrasena_no_se_cambia_desde_seguridad(): void
    {
        $this->superAdmin->update(['password' => 'Anterior2026x']);

        Livewire::test(ManageUserSeguridad::class, ['record' => $this->superAdmin->id])
            ->assertFormFieldIsDisabled('password')
            ->set('data.password', self::CONTRASENA_VALIDA)
            ->call('save');

        $this->assertTrue(Hash::check('Anterior2026x', $this->superAdmin->refresh()->password));
    }
}
