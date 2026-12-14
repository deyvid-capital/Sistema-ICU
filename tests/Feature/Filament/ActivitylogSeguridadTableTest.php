<?php

namespace Tests\Feature\Filament;

use App\Enums\EventoSeguridad;
use App\Filament\Resources\Activitylogs\ActivitylogResource;
use App\Filament\Resources\Activitylogs\Pages\ListActivitylogs;
use App\Models\Area;
use App\Models\User;
use App\Support\Auditoria\AuditorSeguridad;
use App\Support\Auditoria\EtiquetasActividad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * El registro de actividad es la única tabla de auditoría: muestra tanto los
 * cambios de datos como los eventos de acceso.
 */
class ActivitylogSeguridadTableTest extends TestCase
{
    use RefreshDatabase;

    protected User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);

        $this->usuario = User::factory()->create(['name' => 'Deyvid Vladimir']);
        $this->usuario->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

        $this->actingAs($this->usuario);
    }

    private function auditor(): AuditorSeguridad
    {
        return app(AuditorSeguridad::class);
    }

    private function ultimo(): Activity
    {
        return Activity::query()->latest('id')->firstOrFail();
    }

    /**
     * Estado real de la columna «Usuario» tal como la monta la tabla del
     * listado: necesita estar mounted() para resolver record()/getState().
     *
     * @return list<string>
     */
    private function estadoColumnaUsuario(Activity $registro): array
    {
        $tabla = Livewire::test(ListActivitylogs::class)->instance()->getTable();

        return $tabla->getColumn('causer.name')->record($registro)->getState();
    }

    public function test_la_tabla_muestra_eventos_de_acceso_junto_a_los_cambios_de_datos(): void
    {
        $this->auditor()->correoDesconocido('intruso@example.com');
        $acceso = $this->ultimo();

        Area::factory()->create();
        $negocio = Activity::query()->where('log_name', 'usuarios')->latest('id')->firstOrFail();

        Livewire::test(ListActivitylogs::class)
            ->assertCanSeeTableRecords([$acceso, $negocio]);
    }

    public function test_la_columna_usuario_muestra_el_correo_de_un_evento_de_acceso(): void
    {
        $this->auditor()->correoDesconocido('intruso@example.com');

        Livewire::test(ListActivitylogs::class)
            ->assertCanRenderTableColumn('causer.name')
            ->assertSee('intruso@example.com');
    }

    public function test_la_columna_usuario_apila_usuario_correo_e_ip_en_ese_orden(): void
    {
        $this->auditor()->ingresoExitoso($this->usuario);

        $estado = $this->estadoColumnaUsuario($this->ultimo());

        $this->assertSame($this->usuario->name, $estado[0]);
        $this->assertSame($this->usuario->email, $estado[1]);
        $this->assertNotSame('', $estado[2] ?? null);
    }

    public function test_la_columna_usuario_omite_la_linea_de_usuario_sin_causante(): void
    {
        $this->auditor()->correoDesconocido('intruso@example.com');

        $estado = $this->estadoColumnaUsuario($this->ultimo());

        $this->assertSame('intruso@example.com', $estado[0]);
        $this->assertCount(2, $estado, 'Sin causante, la línea de usuario se omite; quedan correo e IP.');
    }

    public function test_la_columna_usuario_muestra_solo_el_usuario_en_un_cambio_de_datos(): void
    {
        Area::factory()->create();

        $estado = $this->estadoColumnaUsuario($this->ultimo());

        $this->assertSame([$this->usuario->name], $estado);
    }

    public function test_la_busqueda_de_usuario_tambien_encuentra_por_ip(): void
    {
        $this->auditor()->registrar(
            EventoSeguridad::OtpSolicitado,
            sujeto: $this->usuario,
            propiedades: ['ip' => '203.0.113.9'],
        );
        $buscado = $this->ultimo();

        $this->auditor()->registrar(
            EventoSeguridad::OtpSolicitado,
            sujeto: $this->usuario,
            propiedades: ['ip' => '198.51.100.1'],
        );
        $otro = $this->ultimo();

        Livewire::test(ListActivitylogs::class)
            ->searchTable('203.0.113.9')
            ->assertCanSeeTableRecords([$buscado])
            ->assertCanNotSeeTableRecords([$otro]);
    }

    public function test_la_columna_evento_traduce_los_eventos_de_seguridad(): void
    {
        $this->auditor()->passwordIncorrecta($this->usuario, 2);

        Livewire::test(ListActivitylogs::class)
            ->assertSee(EventoSeguridad::PasswordIncorrecta->getLabel());
    }

    public function test_la_columna_evento_traduce_los_eventos_de_modelo(): void
    {
        Area::factory()->create();

        Livewire::test(ListActivitylogs::class)
            ->assertSee('Creado')
            ->assertDontSee('activitylog::action.event');
    }

    public function test_el_filtro_de_evento_no_ofrece_la_clave_cruda_de_traduccion(): void
    {
        // Registro histórico sin `event`: el filtro del paquete lo convertía en
        // una opción vacía etiquetada "activitylog::action.event.".
        activity('configuracion')->log('Registro antiguo sin evento');

        $opciones = ActivitylogResource::getEventFilterComponent()->getOptions();

        $planas = [];

        foreach ($opciones as $grupo) {
            $planas = array_merge($planas, is_array($grupo) ? $grupo : [$grupo]);
        }

        $this->assertNotEmpty($planas);
        $this->assertArrayNotHasKey('', $opciones);

        foreach ($planas as $etiqueta) {
            $this->assertStringNotContainsString('activitylog::', (string) $etiqueta);
        }
    }

    public function test_el_filtro_de_evento_ofrece_los_eventos_de_seguridad_y_de_modelo(): void
    {
        $opciones = ActivitylogResource::getEventFilterComponent()->getOptions();

        $this->assertArrayHasKey('created', $opciones['Cambios en datos']);
        $this->assertArrayHasKey('updated', $opciones['Cambios en datos']);

        foreach (EventoSeguridad::cases() as $evento) {
            $this->assertArrayHasKey($evento->value, $opciones['Seguridad y accesos']);
        }
    }

    public function test_el_filtro_de_evento_acota_los_registros(): void
    {
        $this->auditor()->ingresoExitoso($this->usuario);
        $ingreso = $this->ultimo();

        $this->auditor()->correoDesconocido('intruso@example.com');
        $desconocido = $this->ultimo();

        Livewire::test(ListActivitylogs::class)
            ->filterTable('event', [EventoSeguridad::CorreoDesconocido->value])
            ->assertCanSeeTableRecords([$desconocido])
            ->assertCanNotSeeTableRecords([$ingreso]);
    }

    public function test_el_filtro_de_resultado_agrupa_los_accesos_fallidos(): void
    {
        $this->auditor()->ingresoExitoso($this->usuario);
        $ingreso = $this->ultimo();

        $this->auditor()->passwordIncorrecta($this->usuario, 2);
        $fallo = $this->ultimo();

        Livewire::test(ListActivitylogs::class)
            ->filterTable('resultado', 'fallo')
            ->assertCanSeeTableRecords([$fallo])
            ->assertCanNotSeeTableRecords([$ingreso]);
    }

    public function test_la_busqueda_encuentra_por_correo(): void
    {
        $this->auditor()->correoDesconocido('buscado@example.com');
        $buscado = $this->ultimo();

        $this->auditor()->correoDesconocido('otro@example.com');
        $otro = $this->ultimo();

        Livewire::test(ListActivitylogs::class)
            ->searchTable('buscado@')
            ->assertCanSeeTableRecords([$buscado])
            ->assertCanNotSeeTableRecords([$otro]);
    }

    public function test_el_detalle_de_un_evento_de_acceso_carga(): void
    {
        $this->auditor()->accesoDenegado($this->usuario, 'Tu acceso está deshabilitado.');

        $this->get(ActivitylogResource::getUrl('view', ['record' => $this->ultimo()->getKey()], panel: 'admin'))
            ->assertSuccessful();
    }

    public function test_el_detalle_usa_los_textos_del_sistema(): void
    {
        $this->auditor()->ingresoExitoso($this->usuario);

        $this->get(ActivitylogResource::getUrl('view', ['record' => $this->ultimo()->getKey()], panel: 'admin'))
            ->assertSuccessful()
            ->assertSee('Detalle de la actividad')
            ->assertSee('Ingresó al sistema')
            ->assertDontSee('Ingresó Al Sistema');
    }

    public function test_el_detalle_de_un_cambio_traduce_la_descripcion_y_el_boton(): void
    {
        $area = Area::factory()->create();
        $area->update(['area' => 'Área renombrada']);
        $cambio = Activity::query()->where('event', 'updated')->latest('id')->firstOrFail();

        $this->get(ActivitylogResource::getUrl('view', ['record' => $cambio->getKey()], panel: 'admin'))
            ->assertSuccessful()
            ->assertSee(EtiquetasActividad::evento('updated'))
            ->assertDontSee('>updated<', false)
            ->assertSee('Anterior')
            ->assertSee('Nuevo')
            ->assertDontSee('>Editar<', false);
    }

    public function test_el_listado_se_titula_sin_mayusculas_de_mas(): void
    {
        $this->get(ActivitylogResource::getUrl('index', panel: 'admin'))
            ->assertSuccessful()
            ->assertSee('Registro de actividad')
            ->assertDontSee('Registros De Actividad');
    }
}
