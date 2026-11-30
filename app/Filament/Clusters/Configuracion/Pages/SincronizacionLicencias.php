<?php

namespace App\Filament\Clusters\Configuracion\Pages;

use App\Enums\EstadoSincronizacionGraph;
use App\Enums\TipoSincronizacionGraph;
use App\Filament\Clusters\Configuracion\ConfiguracionCluster;
use App\Filament\Widgets\SincronizacionLicencias\HistorialTab;
use App\Filament\Widgets\SincronizacionLicencias\IncidenciasTab;
use App\Filament\Widgets\SincronizacionLicencias\LicenciasNuevasTab;
use App\Filament\Widgets\SincronizacionLicencias\PestanaSincronizacion;
use App\Filament\Widgets\SincronizacionLicencias\SinFichaTab;
use App\Jobs\SincronizarLicenciasMicrosoftJob;
use App\Models\GraphSyncRun;
use App\Services\MicrosoftGraph\EjecutarSincronizacionGraph;
use App\Services\MicrosoftGraph\GraphConfigService;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\On;

/**
 * Lanza la sincronización de licencias con Microsoft 365 y muestra el
 * resultado: estado, contadores, incidencias, cuentas sin ficha, licencias
 * por nombrar e historial.
 */
class SincronizacionLicencias extends Page
{
    use HasPageShield;

    protected string $view = 'filament.clusters.configuracion.pages.sincronizacion-licencias';

    protected static ?string $cluster = ConfiguracionCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?string $navigationLabel = 'Sincronización de licencias';

    protected static ?string $title = 'Sincronización de licencias';

    protected static ?string $slug = 'sincronizacion-licencias';

    protected static ?int $navigationSort = 8;

    /**
     * @var array<string, class-string<PestanaSincronizacion>>
     */
    public const PESTANAS = [
        'incidencias' => IncidenciasTab::class,
        'sin_ficha' => SinFichaTab::class,
        'licencias_nuevas' => LicenciasNuevasTab::class,
        'historial' => HistorialTab::class,
    ];

    /**
     * Corrida elegida en el historial; null muestra la última.
     */
    public ?int $corridaId = null;

    public string $pestana = 'incidencias';

    #[On('corrida-seleccionada')]
    public function seleccionarCorrida(int $id): void
    {
        $this->corridaId = GraphSyncRun::query()->whereKey($id)->exists() ? $id : null;
        $this->pestana = 'incidencias';
    }

    public function corrida(): ?GraphSyncRun
    {
        if ($this->corridaId !== null) {
            $elegida = GraphSyncRun::query()->find($this->corridaId);

            if ($elegida !== null) {
                return $elegida;
            }
        }

        return GraphSyncRun::query()->latest('id')->first();
    }

    public function pestanaActiva(): string
    {
        return array_key_exists($this->pestana, self::PESTANAS) ? $this->pestana : array_key_first(self::PESTANAS);
    }

    public function integracionActiva(): bool
    {
        return app(GraphConfigService::class)->activa();
    }

    public function hayCorridaEnCurso(): bool
    {
        return EjecutarSincronizacionGraph::hayCorridaEnCurso();
    }

    /**
     * Datos de la cabecera: última correcta, estado y duración de la última,
     * y si hay una en curso.
     *
     * @return array{ultima_correcta: ?GraphSyncRun, ultima: ?GraphSyncRun, en_curso: bool}
     */
    public function resumenGeneral(): array
    {
        return [
            'ultima_correcta' => GraphSyncRun::query()->where('estado', EstadoSincronizacionGraph::Correcta)->latest('id')->first(),
            'ultima' => GraphSyncRun::query()->where('estado', '!=', EstadoSincronizacionGraph::EnCurso)->latest('id')->first(),
            'en_curso' => $this->hayCorridaEnCurso(),
        ];
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->accionSincronizar('sincronizarCatalogo', 'Sincronizar catálogo', TipoSincronizacionGraph::Catalogo, Heroicon::OutlinedRectangleStack)->color('gray'),
            $this->accionSincronizar('sincronizarAsignaciones', 'Sincronizar asignaciones', TipoSincronizacionGraph::Asignaciones, Heroicon::OutlinedUserGroup)->color('gray'),
            $this->accionSincronizar('sincronizarTodo', 'Sincronizar todo', TipoSincronizacionGraph::Completa, Heroicon::OutlinedArrowPath),
        ];
    }

    private function accionSincronizar(string $nombre, string $etiqueta, TipoSincronizacionGraph $tipo, Heroicon $icono): Action
    {
        return Action::make($nombre)
            ->label($etiqueta)
            ->icon($icono)
            ->disabled(fn (): bool => ! $this->integracionActiva() || $this->hayCorridaEnCurso())
            ->tooltip(fn (): ?string => match (true) {
                ! $this->integracionActiva() => 'La integración con Microsoft 365 está desactivada.',
                $this->hayCorridaEnCurso() => 'Sincronización en curso.',
                default => null,
            })
            ->action(fn () => $this->lanzar($tipo));
    }

    public function lanzar(TipoSincronizacionGraph $tipo): void
    {
        $corrida = app(EjecutarSincronizacionGraph::class)->iniciar($tipo, auth()->user());

        if ($corrida === null) {
            Notification::make()
                ->warning()
                ->title('No se inició la sincronización')
                ->body($this->integracionActiva() ? 'Ya hay una sincronización en curso.' : 'La integración con Microsoft 365 está desactivada.')
                ->send();

            return;
        }

        SincronizarLicenciasMicrosoftJob::dispatch($corrida);

        $this->corridaId = null;

        Notification::make()
            ->success()
            ->title('Sincronización en curso')
            ->body('Puedes seguir usando el panel. Esta página se actualiza sola.')
            ->send();
    }
}
