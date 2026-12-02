<?php

namespace App\Filament\Clusters\Informes\Tablas;

use App\Enums\EstadoAprobacionExcepcion;
use App\Filament\Clusters\Informes\Pages\InformeSoftwareLicencias;
use App\Filament\Clusters\Informes\Tablas\Concerns\ConDatosDePersona;
use App\Models\SoftwareExc;
use App\Support\Informes\ColumnaDeInforme;
use App\Support\Informes\IndicadoresDeControl;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExcepcionesSoftwareTabla extends TablaDeInforme
{
    use ConDatosDePersona;

    public const CASOS_PENDIENTES = 'pendientes';

    protected static string $pagina = InformeSoftwareLicencias::class;

    public static function getEtiqueta(): string
    {
        return 'Excepciones';
    }

    protected function nombreDeArchivo(): string
    {
        return 'excepciones-de-software';
    }

    protected function consulta(): Builder
    {
        return SoftwareExc::query()->with([
            ...$this->relacionesDePersona(),
            'software:id_software,nombre_software',
            'decididoPor:id,name,nombres,apellidos',
        ]);
    }

    public function columnas(): array
    {
        return [
            $this->columnaPersona(),
            $this->columnaArea(),
            $this->columnaEstadoPersona(),
            ColumnaDeInforme::make('software.nombre_software', 'Software'),
            ColumnaDeInforme::make('tipo_excepcion', 'Tipo'),
            ColumnaDeInforme::make('fecha_inicio', 'Desde')->fecha()->ordenable(),
            ColumnaDeInforme::make('fecha_fin', 'Hasta')->fecha()->ordenable(),
            ColumnaDeInforme::make('estado_aprobacion', 'Estado')->badge(),
            ColumnaDeInforme::make('decidido_por', 'Decidida por')
                ->valor(fn (SoftwareExc $excepcion): ?string => static::nombreDePersona($excepcion->decididoPor)),
        ];
    }

    protected function filtros(): array
    {
        return [
            SelectFilter::make('estado_aprobacion')
                ->label('Estado de la excepción')
                ->options(EstadoAprobacionExcepcion::class),
            $this->filtroEstadoPersona(),
            $this->filtroArea(),
        ];
    }

    protected static function filtrosDeCasos(string $casos): ?array
    {
        return $casos === self::CASOS_PENDIENTES
            ? ['estado_aprobacion' => ['value' => EstadoAprobacionExcepcion::Pendiente->value]]
            : null;
    }

    public static function contarCasos(string $casos): ?int
    {
        return $casos === self::CASOS_PENDIENTES
            ? app(IndicadoresDeControl::class)->excepcionesPendientes()
            : null;
    }

    protected function textoSinDatos(): string
    {
        return $this->casos === self::CASOS_PENDIENTES
            ? 'Todo en orden: no hay excepciones pendientes de aprobar'
            : parent::textoSinDatos();
    }

    protected function configurarTabla(Table $table): Table
    {
        return $table->defaultSort('fecha_inicio', 'desc');
    }
}
