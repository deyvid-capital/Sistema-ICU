<?php

namespace App\Filament\Clusters\Informes\Tablas;

use App\Enums\EstadoPersona;
use App\Enums\OrigenLicencia;
use App\Filament\Clusters\Informes\Pages\InformeSoftwareLicencias;
use App\Filament\Clusters\Informes\Tablas\Concerns\ConDatosDePersona;
use App\Models\Licencia;
use App\Models\LicenciaUsuario;
use App\Support\Informes\ColumnaDeInforme;
use App\Support\Informes\IndicadoresDeControl;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LicenciasTabla extends TablaDeInforme
{
    use ConDatosDePersona;

    public const CASOS_BAJA = 'baja';

    protected static string $pagina = InformeSoftwareLicencias::class;

    public static function getEtiqueta(): string
    {
        return 'Licencias';
    }

    protected function nombreDeArchivo(): string
    {
        return 'licencias';
    }

    protected function consulta(): Builder
    {
        return LicenciaUsuario::query()->with([...$this->relacionesDePersona(), 'licencia:id,nombre_licencia']);
    }

    public function columnas(): array
    {
        return [
            ColumnaDeInforme::make('licencia.nombre_licencia', 'Licencia'),
            $this->columnaPersona(),
            $this->columnaArea(),
            $this->columnaEstadoPersona(),
            ColumnaDeInforme::make('estado', 'Asignada')->booleano(),
            ColumnaDeInforme::make('fecha', 'Fecha de asignación')->fecha()->ordenable(),
            ColumnaDeInforme::make('origen', 'Origen')->badge(),
        ];
    }

    protected function filtros(): array
    {
        return [
            SelectFilter::make('licencia')
                ->label('Licencia')
                ->options(fn (): array => Licencia::query()->orderBy('nombre_licencia')->pluck('nombre_licencia', 'id')->all())
                ->searchable()
                ->multiple()
                ->query(fn (Builder $query, array $data): Builder => blank($data['values'] ?? null)
                    ? $query
                    : $query->whereIn('licencia_id', $data['values'])),
            TernaryFilter::make('estado')
                ->label('Asignada')
                ->placeholder('Todas')
                ->trueLabel('Sí')
                ->falseLabel('No'),
            SelectFilter::make('origen')
                ->label('Origen')
                ->options(OrigenLicencia::class),
            $this->filtroEstadoPersona(),
            $this->filtroArea(),
        ];
    }

    protected static function filtrosDeCasos(string $casos): ?array
    {
        return $casos === self::CASOS_BAJA
            ? ['estado' => ['value' => true], 'estado_persona' => ['value' => EstadoPersona::DeBaja->value]]
            : null;
    }

    public static function contarCasos(string $casos): ?int
    {
        return $casos === self::CASOS_BAJA
            ? app(IndicadoresDeControl::class)->licenciasDePersonasDeBaja()
            : null;
    }

    protected function textoSinDatos(): string
    {
        return $this->casos === self::CASOS_BAJA
            ? 'Todo en orden: ninguna persona de baja tiene licencias asignadas'
            : parent::textoSinDatos();
    }

    protected function configurarTabla(Table $table): Table
    {
        return $table->defaultSort('fecha', 'desc');
    }
}
