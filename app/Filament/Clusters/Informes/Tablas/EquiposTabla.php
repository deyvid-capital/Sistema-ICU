<?php

namespace App\Filament\Clusters\Informes\Tablas;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoPersona;
use App\Filament\Clusters\Informes\Pages\InformeEquipos;
use App\Filament\Clusters\Informes\Tablas\Concerns\ConDatosDePersona;
use App\Filament\Widgets\GarantiasPorVencerTable;
use App\Models\Equipo;
use App\Support\Informes\ColumnaDeInforme;
use App\Support\Informes\IndicadoresDeControl;
use Carbon\CarbonImmutable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * La base no guarda un «tipo» de equipo: en su lugar se muestra el nombre del
 * equipo (`nombre_equipo`).
 */
class EquiposTabla extends TablaDeInforme
{
    use ConDatosDePersona;

    public const CASOS_GARANTIA_VENCIDA = 'garantia_vencida';

    public const CASOS_ASIGNADOS_A_BAJA = 'asignados_a_baja';

    protected static string $pagina = InformeEquipos::class;

    public static function getEtiqueta(): string
    {
        return 'Inventario de equipos';
    }

    protected function nombreDeArchivo(): string
    {
        return 'equipos';
    }

    protected function relacionPersona(): ?string
    {
        return 'asignacionActiva.usuario';
    }

    protected function consulta(): Builder
    {
        return Equipo::query()
            ->with([...$this->relacionesDePersona(), 'modelo:id,nombre'])
            ->withMax('mantenimientos as ultimo_mantenimiento', 'fecha_soporte');
    }

    public function columnas(): array
    {
        return [
            ColumnaDeInforme::make('service_tag', 'Service tag')->buscable()->ordenable(),
            ColumnaDeInforme::make('nombre_equipo', 'Nombre del equipo')->buscable(),
            ColumnaDeInforme::make('modelo.nombre', 'Modelo'),
            ColumnaDeInforme::make('estado', 'Estado')->badge(),
            $this->columnaPersona('Asignado a'),
            $this->columnaArea(),
            $this->columnaEstadoPersona(),
            ColumnaDeInforme::make('venc_garantia', 'Fin de garantía')->fecha()->ordenable(),
            ColumnaDeInforme::make('ultimo_mantenimiento', 'Último mantenimiento')
                ->valor(fn (Equipo $equipo): ?CarbonImmutable => filled($equipo->ultimo_mantenimiento)
                    ? CarbonImmutable::parse($equipo->ultimo_mantenimiento)
                    : null)
                ->fecha(),
        ];
    }

    protected function filtros(): array
    {
        $diasDeAviso = GarantiasPorVencerTable::DIAS_DE_AVISO;

        return [
            SelectFilter::make('estado')
                ->label('Estado del equipo')
                ->options(EstadoEquipo::class)
                ->multiple(),
            SelectFilter::make('asignacion')
                ->label('Asignado / libre')
                ->options(['asignado' => 'Asignado a una persona', 'libre' => 'Libre'])
                ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                    'asignado' => $query->whereHas('asignacionActiva'),
                    'libre' => $query->whereDoesntHave('asignacionActiva'),
                    default => $query,
                }),
            SelectFilter::make('garantia')
                ->label('Garantía')
                ->options([
                    'vigente' => 'Vigente',
                    'por_vencer' => "Por vencer (próximos {$diasDeAviso} días)",
                    'vencida' => 'Vencida',
                ])
                ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                    'vigente' => $query->whereDate('venc_garantia', '>', today()->addDays($diasDeAviso)),
                    'por_vencer' => $query->whereDate('venc_garantia', '>=', today())->whereDate('venc_garantia', '<=', today()->addDays($diasDeAviso)),
                    'vencida' => $query->whereDate('venc_garantia', '<', today()),
                    default => $query,
                }),
            $this->filtroEstadoPersona(),
            $this->filtroArea(),
            SelectFilter::make('mantenimiento')
                ->label('Último mantenimiento')
                ->options([
                    '6' => 'Hace más de 6 meses (o nunca)',
                    '12' => 'Hace más de 12 meses (o nunca)',
                    '24' => 'Hace más de 24 meses (o nunca)',
                ])
                ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                    ? $query
                    : $query->whereDoesntHave('mantenimientos', fn (Builder $mantenimientos): Builder => $mantenimientos
                        ->whereDate('fecha_soporte', '>=', today()->subMonths((int) $data['value'])))),
        ];
    }

    protected static function filtrosDeCasos(string $casos): ?array
    {
        return match ($casos) {
            self::CASOS_GARANTIA_VENCIDA => [
                'estado' => ['values' => [EstadoEquipo::Asignado->value]],
                'garantia' => ['value' => 'vencida'],
            ],
            self::CASOS_ASIGNADOS_A_BAJA => ['estado_persona' => ['value' => EstadoPersona::DeBaja->value]],
            default => null,
        };
    }

    public static function contarCasos(string $casos): ?int
    {
        return match ($casos) {
            self::CASOS_GARANTIA_VENCIDA => app(IndicadoresDeControl::class)->equiposConGarantiaVencida(),
            self::CASOS_ASIGNADOS_A_BAJA => Equipo::query()
                ->whereHas('asignacionActiva.usuario', fn (Builder $usuarios): Builder => EstadoPersona::DeBaja->filtrar($usuarios))
                ->count(),
            default => null,
        };
    }

    protected function textoSinDatos(): string
    {
        return match ($this->casos) {
            self::CASOS_GARANTIA_VENCIDA => 'Todo en orden: no hay equipos en uso con la garantía vencida',
            self::CASOS_ASIGNADOS_A_BAJA => 'Todo en orden: no hay equipos asignados a personas de baja',
            default => parent::textoSinDatos(),
        };
    }

    protected function configurarTabla(Table $table): Table
    {
        return $table->defaultSort('service_tag');
    }
}
