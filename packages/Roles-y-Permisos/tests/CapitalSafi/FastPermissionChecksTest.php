<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\CapitalSafi;

use CapitalSafi\Shield\Tests\Fixtures\Models\FastUser;
use CapitalSafi\Shield\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use ReflectionProperty;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class FastPermissionChecksTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('Update:User', 'web');
        Permission::findOrCreate('Delete:User', 'web');
        Role::findOrCreate('editor', 'web')->givePermissionTo('Update:User');
        Role::findOrCreate('lector', 'web');
    }

    #[Test]
    public function responde_igual_que_spatie(): void
    {
        $editor = $this->user()->assignRole('editor');
        $lector = $this->user()->assignRole('lector');

        $this->assertTrue($editor->can('Update:User'));
        $this->assertFalse($editor->can('Delete:User'));
        $this->assertFalse($lector->can('Update:User'));
        $this->assertTrue($editor->hasPermissionTo('Update:User'));
        $this->assertTrue($editor->checkPermissionTo('Update:User'));
    }

    #[Test]
    public function un_permiso_inexistente_lanza_la_excepcion_de_spatie(): void
    {
        $user = $this->user()->assignRole('editor');

        $this->assertFalse($user->can('NoExiste:User'));
        $this->assertFalse($user->checkPermissionTo('NoExiste:User'));

        $this->expectException(PermissionDoesNotExist::class);
        $user->hasPermissionTo('NoExiste:User');
    }

    #[Test]
    public function un_guard_distinto_no_confunde_permisos(): void
    {
        $user = $this->user()->assignRole('editor');

        $this->expectException(PermissionDoesNotExist::class);
        $user->hasPermissionTo('Update:User', 'api');
    }

    #[Test]
    public function despues_de_la_primera_consulta_no_hay_mas_consultas(): void
    {
        $user = FastUser::query()->find($this->user()->assignRole('editor')->getKey());
        app(PermissionRegistrar::class)->clearPermissionsCollection();

        DB::enableQueryLog();
        $user->can('Update:User');
        $primera = count(DB::getQueryLog());

        DB::flushQueryLog();
        foreach (range(1, 50) as $ignored) {
            $user->can('Update:User');
            $user->can('Delete:User');
        }
        $siguientes = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $primera);
        $this->assertSame(0, $siguientes);
    }

    #[Test]
    public function permisos_directos_y_cambios_de_rol_se_reflejan_en_la_misma_instancia(): void
    {
        $user = $this->user()->assignRole('lector');
        $this->assertFalse($user->can('Update:User'));

        $user->assignRole('editor');
        $this->assertTrue($user->can('Update:User'));

        $user->removeRole('editor');
        $this->assertFalse($user->can('Update:User'));

        $user->givePermissionTo('Delete:User');
        $this->assertTrue($user->can('Delete:User'));

        $user->revokePermissionTo('Delete:User');
        $this->assertFalse($user->can('Delete:User'));
    }

    #[Test]
    public function editar_un_rol_invalida_a_los_usuarios_ya_cargados(): void
    {
        $user = $this->user()->assignRole('editor');
        $this->assertTrue($user->can('Update:User'));

        Role::findByName('editor', 'web')->syncPermissions(['Delete:User']);

        $this->assertFalse($user->can('Update:User'));
        $this->assertTrue($user->can('Delete:User'));
    }

    #[Test]
    public function lo_leido_no_sobrevive_a_la_serializacion(): void
    {
        $user = $this->user()->assignRole('editor');
        $user->can('Update:User');

        $restaurado = unserialize(serialize($user));

        $propiedad = new ReflectionProperty($restaurado, 'permissionSnapshot');
        $this->assertNull($propiedad->getValue($restaurado));
        $this->assertTrue($restaurado->can('Update:User'));
    }

    #[Test]
    public function con_equipos_o_comodines_decide_spatie(): void
    {
        config()->set('permission.enable_wildcard_permission', true);

        $user = $this->user()->givePermissionTo('Update:User');

        $this->assertTrue($user->hasPermissionTo('Update:User'));
        $propiedad = new ReflectionProperty($user, 'permissionSnapshot');
        $this->assertNull($propiedad->getValue($user));
    }

    private function user(): FastUser
    {
        return FastUser::query()->create([
            'name' => 'Prueba',
            'email' => uniqid('u', true) . '@example.com',
            'password' => 'x',
        ]);
    }
}
