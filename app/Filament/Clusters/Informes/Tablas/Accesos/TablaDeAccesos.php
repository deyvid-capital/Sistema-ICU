<?php

namespace App\Filament\Clusters\Informes\Tablas\Accesos;

use App\Enums\EstadoPersona;
use App\Filament\Clusters\Informes\Pages\InformeAccesos;
use App\Filament\Clusters\Informes\Tablas\Concerns\ConDatosDePersona;
use App\Filament\Clusters\Informes\Tablas\TablaDeInforme;
use App\Support\Informes\ColumnaDeInforme;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Una pestaña del informe de Accesos: un tipo de acceso (tabla con `usuario_id`
 * y `estado`). Cada subclase solo dice su modelo y las columnas del recurso.
 */
abstract class TablaDeAccesos extends TablaDeInforme
{
    use ConDatosDePersona;

    public const CASOS_BAJA_CON_ACCESO = 'baja_con_acceso';

    protected static string $pagina = InformeAccesos::class;

    /**
     * @return class-string<Model>
     */
    abstract protected static function modelo(): string;

    /**
     * @return list<ColumnaDeInforme>
     */
    abstract protected function columnasDelRecurso(): array;

    /**
     * @return list<string>
     */
    protected function relacionesDelRecurso(): array
    {
        return [];
    }

    protected function columnaFecha(): ColumnaDeInforme
    {
        return ColumnaDeInforme::make('created_at', 'Registrado el')->fecha(enZonaHoraria: true)->ordenable();
    }

    protected function consulta(): Builder
    {
        return static::modelo()::query()->with([...$this->relacionesDePersona(), ...$this->relacionesDelRecurso()]);
    }

    public function columnas(): array
    {
        return [
            $this->columnaPersona(),
            $this->columnaArea(),
            $this->columnaCargo(),
            $this->columnaEstadoPersona(),
            ...$this->columnasDelRecurso(),
            ColumnaDeInforme::make('estado', 'Estado del acceso')
                ->valor(fn (Model $acceso): ?string => match ($acceso->estado) {
                    true => 'Activo',
                    false => 'Inactivo',
                    default => null,
                })
                ->badge(fn (?string $state): string => $state === 'Activo' ? 'success' : 'gray'),
            $this->columnaFecha(),
        ];
    }

    protected function filtros(): array
    {
        return [
            TernaryFilter::make('estado')
                ->label('Estado del acceso')
                ->placeholder('Todos')
                ->trueLabel('Activo')
                ->falseLabel('Inactivo'),
            $this->filtroEstadoPersona(),
            $this->filtroArea(),
            $this->filtroCargo(),
            Filter::make(self::CASOS_BAJA_CON_ACCESO)
                ->label('Solo personas de baja con acceso activo')
                ->toggle()
                ->query(fn (Builder $query): Builder => static::soloBajasConAccesoActivo($query)),
        ];
    }

    /**
     * @param  Builder<Model>  $accesos
     * @return Builder<Model>
     */
    public static function soloBajasConAccesoActivo(Builder $accesos): Builder
    {
        return $accesos
            ->where('estado', true)
            ->whereHas('usuario', fn (Builder $usuarios): Builder => EstadoPersona::DeBaja->filtrar($usuarios));
    }

    protected static function filtrosDeCasos(string $casos): ?array
    {
        return $casos === self::CASOS_BAJA_CON_ACCESO
            ? [self::CASOS_BAJA_CON_ACCESO => ['isActive' => true]]
            : null;
    }

    public static function contarCasos(string $casos): ?int
    {
        return $casos === self::CASOS_BAJA_CON_ACCESO
            ? static::soloBajasConAccesoActivo(static::modelo()::query())->count()
            : null;
    }

    protected function textoSinDatos(): string
    {
        return $this->casos === self::CASOS_BAJA_CON_ACCESO
            ? 'Todo en orden: ninguna persona de baja tiene este acceso activo'
            : parent::textoSinDatos();
    }

    protected function configurarTabla(Table $table): Table
    {
        return $table->defaultSort(fn (Builder $query): Builder => $query->orderByDesc($query->getModel()->qualifyColumn('id')));
    }
}
