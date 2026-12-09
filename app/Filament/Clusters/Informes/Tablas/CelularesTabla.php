<?php

namespace App\Filament\Clusters\Informes\Tablas;

use App\Enums\EstadoPersona;
use App\Filament\Clusters\Informes\Pages\InformeCelulares;
use App\Filament\Clusters\Informes\Tablas\Concerns\ConDatosDePersona;
use App\Models\Celular;
use App\Support\Informes\ColumnaDeInforme;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * La base no guarda número de línea ni estado del celular: el estado se deduce
 * de si tiene una asignación vigente (Asignado / Libre).
 */
class CelularesTabla extends TablaDeInforme
{
    use ConDatosDePersona;

    public const CASOS_ASIGNADOS_A_BAJA = 'asignados_a_baja';

    protected static string $pagina = InformeCelulares::class;

    public static function getEtiqueta(): string
    {
        return 'Inventario de celulares';
    }

    protected function nombreDeArchivo(): string
    {
        return 'celulares';
    }

    protected function relacionPersona(): ?string
    {
        return 'asignacionActiva.usuario';
    }

    protected function consulta(): Builder
    {
        return Celular::query()->with($this->relacionesDePersona());
    }

    public function columnas(): array
    {
        return [
            ColumnaDeInforme::make('marca', 'Marca')->buscable()->ordenable(),
            ColumnaDeInforme::make('modelo', 'Modelo')->buscable()->ordenable(),
            ColumnaDeInforme::make('imei', 'IMEI')->buscable(),
            ColumnaDeInforme::make('estado', 'Estado')
                ->valor(fn (Celular $celular): string => $celular->asignacionActiva !== null ? 'Asignado' : 'Libre')
                ->badge(fn (?string $state): string => $state === 'Asignado' ? 'success' : 'gray'),
            $this->columnaPersona('Asignado a'),
            $this->columnaArea(),
            $this->columnaEstadoPersona(),
            ColumnaDeInforme::make('asignacionActiva.fecha_inicio', 'Fecha de entrega')->fecha(),
        ];
    }

    protected function filtros(): array
    {
        return [
            SelectFilter::make('asignacion')
                ->label('Estado')
                ->options(['asignado' => 'Asignado', 'libre' => 'Libre'])
                ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                    'asignado' => $query->whereHas('asignacionActiva'),
                    'libre' => $query->whereDoesntHave('asignacionActiva'),
                    default => $query,
                }),
            $this->filtroEstadoPersona(),
            $this->filtroArea(),
        ];
    }

    protected static function filtrosDeCasos(string $casos): ?array
    {
        return $casos === self::CASOS_ASIGNADOS_A_BAJA
            ? ['estado_persona' => ['value' => EstadoPersona::DeBaja->value]]
            : null;
    }

    public static function contarCasos(string $casos): ?int
    {
        return $casos === self::CASOS_ASIGNADOS_A_BAJA
            ? Celular::query()
                ->whereHas('asignacionActiva.usuario', fn (Builder $usuarios): Builder => EstadoPersona::DeBaja->filtrar($usuarios))
                ->count()
            : null;
    }

    protected function textoSinDatos(): string
    {
        return $this->casos === self::CASOS_ASIGNADOS_A_BAJA
            ? 'Todo en orden: no hay celulares asignados a personas de baja'
            : parent::textoSinDatos();
    }

    protected function configurarTabla(Table $table): Table
    {
        return $table->defaultSort(fn (Builder $query): Builder => $query->orderBy('marca')->orderBy('modelo'));
    }
}
