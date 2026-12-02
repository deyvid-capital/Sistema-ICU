<?php

namespace App\Filament\Clusters\Informes\Tablas;

use App\Enums\EstadoPersona;
use App\Filament\Clusters\Informes\Pages\InformePersonal;
use App\Filament\Clusters\Informes\Tablas\Concerns\ConDatosDePersona;
use App\Models\Fondo;
use App\Models\User;
use App\Support\Informes\ColumnaDeInforme;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Con el filtro por defecto (Estado = Activo) da la misma lista que daba
 * «Lista usuarios»: Alta vigente, ordenada por apellidos y nombres.
 */
class PersonalTabla extends TablaDeInforme
{
    use ConDatosDePersona;

    protected static string $pagina = InformePersonal::class;

    public static function getEtiqueta(): string
    {
        return 'Personas registradas';
    }

    public static function getIcono(): Heroicon
    {
        return Heroicon::OutlinedUsers;
    }

    protected function nombreDeArchivo(): string
    {
        return 'personal';
    }

    protected function relacionPersona(): ?string
    {
        return null;
    }

    protected function consulta(): Builder
    {
        return User::query()
            ->with(['area:id_area,area', 'cargo:id_cargo,cargo', 'ultimoMovimiento'])
            ->withMax(['movimientos as fecha_ultima_alta' => fn (Builder $query): Builder => $query->where('tipo', 'Alta')], 'fecha');
    }

    public function columnas(): array
    {
        return [
            $this->columnaPersona('Nombre completo'),
            ColumnaDeInforme::make('carnet', 'Carnet'),
            ColumnaDeInforme::make('email', 'Correo'),
            ColumnaDeInforme::make('telefono', 'Celular'),
            $this->columnaArea(),
            $this->columnaCargo(),
            $this->columnaEstadoPersona('Estado'),
            ColumnaDeInforme::make('fecha_ultima_alta', 'Fecha de alta')
                ->valor(fn (User $usuario): ?CarbonImmutable => filled($usuario->fecha_ultima_alta)
                    ? CarbonImmutable::parse($usuario->fecha_ultima_alta)
                    : null)
                ->fecha(),
            ColumnaDeInforme::make('fecha_baja', 'Fecha de baja')
                ->valor(fn (User $usuario): mixed => $usuario->ultimoMovimiento?->tipo === 'Baja'
                    ? $usuario->ultimoMovimiento->fecha
                    : null)
                ->fecha(),
        ];
    }

    protected function filtros(): array
    {
        return [
            $this->filtroEstadoPersona(EstadoPersona::Activo, 'Estado'),
            $this->filtroArea(),
            $this->filtroCargo(),
            SelectFilter::make('fondo')
                ->label('Fondo (acceso DAZA)')
                ->options(fn (): array => Fondo::query()->orderBy('codigo')->pluck('codigo', 'id_fondo')->all())
                ->searchable()
                ->multiple()
                ->query(fn (Builder $query, array $data): Builder => blank($data['values'] ?? null)
                    ? $query
                    : $query->whereHas('accesosDaza', fn (Builder $accesos): Builder => $accesos->whereIn('fondo_id', $data['values']))),
            static::filtroRangoDeFechas('fecha_alta', 'Fecha de alta', fn (Builder $query, ?string $desde, ?string $hasta): Builder => $query
                ->whereHas('movimientos', fn (Builder $movimientos): Builder => $movimientos
                    ->where('tipo', 'Alta')
                    ->when($desde, fn (Builder $q): Builder => $q->whereDate('fecha', '>=', $desde))
                    ->when($hasta, fn (Builder $q): Builder => $q->whereDate('fecha', '<=', $hasta)))),
        ];
    }

    protected function configurarTabla(Table $table): Table
    {
        return $table->defaultSort(fn (Builder $query): Builder => $query
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('name'));
    }
}
