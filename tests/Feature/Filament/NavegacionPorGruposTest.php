<?php

namespace Tests\Feature\Filament;

use App\Enums\GrupoNavegacion;
use App\Filament\Resources\AccesoDazas\AccesoDazaResource;
use App\Filament\Resources\Cargadors\CargadorResource;
use App\Filament\Resources\Celulares\CelularResource;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Filament\Resources\EntregaEquipos\Pages\ListEntregaEquipos;
use App\Filament\Resources\Equipos\EquipoResource;
use App\Filament\Resources\Equipos\Pages\ListEquipos;
use App\Filament\Resources\Fondos\FondoResource;
use App\Filament\Resources\Licencias\LicenciaResource;
use App\Filament\Resources\MantenimientoEquipos\MantenimientoEquipoResource;
use App\Filament\Resources\PdfCelulars\PdfCelularResource;
use App\Filament\Resources\PdfEquipos\PdfEquipoResource;
use App\Filament\Resources\RecepcionEquipos\Pages\ListRecepcionEquipos;
use App\Filament\Resources\RecepcionEquipos\RecepcionEquipoResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NavegacionPorGruposTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);

        $this->actingAs(User::factory()->create());

        Filament::setCurrentPanel('admin');
    }

    /**
     * @return array<string, array{class-string<resource>, GrupoNavegacion}>
     */
    public static function resourcesPorGrupo(): array
    {
        return [
            'usuarios' => [UserResource::class, GrupoNavegacion::Usuarios],
            'licencias' => [LicenciaResource::class, GrupoNavegacion::Software],
            'accesos daza' => [AccesoDazaResource::class, GrupoNavegacion::Accesos],
            'fondos' => [FondoResource::class, GrupoNavegacion::Recursos],
            'equipos' => [EquipoResource::class, GrupoNavegacion::Equipos],
            'cargadores' => [CargadorResource::class, GrupoNavegacion::Equipos],
            'entregas de equipo' => [EntregaEquipoResource::class, GrupoNavegacion::Asignacion],
            'recepciones de equipo' => [RecepcionEquipoResource::class, GrupoNavegacion::Asignacion],
            'mantenimientos' => [MantenimientoEquipoResource::class, GrupoNavegacion::Asignacion],
            'celulares' => [CelularResource::class, GrupoNavegacion::Celulares],
        ];
    }

    /**
     * @param  class-string<resource>  $resource
     */
    #[DataProvider('resourcesPorGrupo')]
    public function test_cada_resource_esta_en_su_grupo_sin_cluster(string $resource, GrupoNavegacion $grupo): void
    {
        $this->assertSame($grupo, $resource::getNavigationGroup());
        $this->assertNull($resource::getCluster());
    }

    public function test_las_urls_ya_no_llevan_el_prefijo_del_cluster(): void
    {
        $this->assertStringEndsWith('/admin/equipos', EquipoResource::getUrl('index'));
        $this->assertStringEndsWith('/admin/cargadors', CargadorResource::getUrl('index'));
        $this->assertStringNotContainsString('asignacion-formularios', EntregaEquipoResource::getUrl('index'));
    }

    public function test_el_menu_muestra_los_grupos_en_el_orden_del_enum(): void
    {
        $etiquetas = collect(Filament::getNavigation())
            ->map(fn (NavigationGroup $grupo): ?string => $grupo->getLabel())
            ->filter(fn (?string $etiqueta): bool => in_array($etiqueta, array_map(
                fn (GrupoNavegacion $grupo): string => $grupo->getLabel(),
                GrupoNavegacion::cases(),
            ), true))
            ->values()
            ->all();

        $this->assertSame([
            'Usuarios',
            'Software y licencias',
            'Accesos',
            'Recursos compartidos',
            'Equipos',
            'Asignación',
            'Celulares',
        ], $etiquetas);
    }

    public function test_el_grupo_solo_lleva_icono_con_el_sidebar_plegable(): void
    {
        $grupo = GrupoNavegacion::paraPanel()[GrupoNavegacion::Equipos->name];

        Filament::getCurrentPanel()->sidebarCollapsibleOnDesktop(true);
        $this->assertSame(Heroicon::OutlinedComputerDesktop, $grupo->getIcon());

        Filament::getCurrentPanel()->sidebarCollapsibleOnDesktop(false);
        $this->assertNull($grupo->getIcon());
    }

    public function test_los_listados_cargan(): void
    {
        Livewire::test(ListEquipos::class)->assertOk();
        Livewire::test(ListEntregaEquipos::class)->assertOk();
        Livewire::test(ListRecepcionEquipos::class)->assertOk();
    }

    public function test_las_asignaciones_ya_no_tienen_menu_propio(): void
    {
        $this->assertFalse(class_exists('App\\Filament\\Resources\\AsignacionEquipos\\AsignacionEquipoResource'));
        $this->assertFalse(class_exists('App\\Filament\\Resources\\AsigCelulars\\AsigCelularResource'));
    }

    public function test_resources_ocultos_no_registran_navegacion(): void
    {
        $this->assertFalse(PdfEquipoResource::shouldRegisterNavigation());
        $this->assertFalse(PdfCelularResource::shouldRegisterNavigation());
        $this->assertFalse(class_exists('App\\Filament\\Resources\\Firmantes\\FirmanteResource'));
    }
}
