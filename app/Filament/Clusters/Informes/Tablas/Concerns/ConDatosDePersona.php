<?php

namespace App\Filament\Clusters\Informes\Tablas\Concerns;

use App\Enums\EstadoPersona;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\User;
use App\Support\Informes\ColumnaDeInforme;
use Closure;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Columnas y filtros de la persona (nombre, área, cargo y estado) que comparten
 * casi todos los informes.
 *
 * `relacionPersona()` es la ruta del registro a su usuario («usuario»,
 * «asignacionActiva.usuario»...). Null cuando el registro ya es el usuario.
 */
trait ConDatosDePersona
{
    protected function relacionPersona(): ?string
    {
        return 'usuario';
    }

    public static function nombreDePersona(?User $usuario): ?string
    {
        if ($usuario === null) {
            return null;
        }

        $nombre = trim((string) $usuario->name) ?: trim("{$usuario->nombres} {$usuario->apellidos}");

        return $nombre !== '' ? $nombre : null;
    }

    protected function columnaPersona(string $etiqueta = 'Persona'): ColumnaDeInforme
    {
        return ColumnaDeInforme::make($this->rutaPersona('name'), $etiqueta)
            ->valor(fn (Model|array $fila): ?string => static::nombreDePersona($this->personaDe($fila)))
            ->buscable(['name', 'nombres', 'apellidos', 'email', 'carnet'])
            ->ordenable();
    }

    protected function columnaArea(): ColumnaDeInforme
    {
        return ColumnaDeInforme::make($this->rutaPersona('area.area'), 'Área');
    }

    protected function columnaCargo(): ColumnaDeInforme
    {
        return ColumnaDeInforme::make($this->rutaPersona('cargo.cargo'), 'Cargo');
    }

    protected function columnaEstadoPersona(string $etiqueta = 'Estado de la persona'): ColumnaDeInforme
    {
        return ColumnaDeInforme::make($this->rutaPersona('ultimoMovimiento.tipo'), $etiqueta)
            ->valor(fn (Model|array $fila): ?EstadoPersona => $this->personaDe($fila) !== null
                ? EstadoPersona::deUsuario($this->personaDe($fila))
                : null)
            ->badge();
    }

    /**
     * @return list<string>
     */
    protected function relacionesDePersona(): array
    {
        return [
            $this->rutaPersona('area'),
            $this->rutaPersona('cargo'),
            $this->rutaPersona('ultimoMovimiento'),
        ];
    }

    protected function filtroEstadoPersona(?EstadoPersona $porDefecto = null, string $etiqueta = 'Estado de la persona'): SelectFilter
    {
        return SelectFilter::make('estado_persona')
            ->label($etiqueta)
            ->options(EstadoPersona::opciones())
            ->default($porDefecto?->value)
            ->query(function (Builder $query, array $data): Builder {
                $estado = EstadoPersona::tryFrom((string) ($data['value'] ?? ''));

                return $estado === null
                    ? $query
                    : $this->sobrePersona($query, fn (Builder $usuarios): Builder => $estado->filtrar($usuarios));
            });
    }

    protected function filtroArea(): SelectFilter
    {
        return SelectFilter::make('area')
            ->label('Área')
            ->options(fn (): array => Area::query()->orderBy('area')->pluck('area', 'id_area')->all())
            ->searchable()
            ->multiple()
            ->query(fn (Builder $query, array $data): Builder => blank($data['values'] ?? null)
                ? $query
                : $this->sobrePersona($query, fn (Builder $usuarios): Builder => $usuarios->whereIn('id_area', $data['values'])));
    }

    protected function filtroCargo(): SelectFilter
    {
        return SelectFilter::make('cargo')
            ->label('Cargo')
            ->options(fn (): array => Cargo::query()->orderBy('cargo')->pluck('cargo', 'id_cargo')->all())
            ->searchable()
            ->multiple()
            ->query(fn (Builder $query, array $data): Builder => blank($data['values'] ?? null)
                ? $query
                : $this->sobrePersona($query, fn (Builder $usuarios): Builder => $usuarios->whereIn('id_cargo', $data['values'])));
    }

    /**
     * Aplica una condición sobre los usuarios a la consulta del informe.
     *
     * @param  Closure(Builder<User>): Builder<User>  $condicion
     */
    protected function sobrePersona(Builder $query, Closure $condicion): Builder
    {
        $relacion = $this->relacionPersona();

        return $relacion === null
            ? $condicion($query)
            : $query->whereHas($relacion, $condicion);
    }

    protected function rutaPersona(string $atributo): string
    {
        $relacion = $this->relacionPersona();

        return $relacion === null ? $atributo : "{$relacion}.{$atributo}";
    }

    /**
     * @param  Model|array<string, mixed>  $fila
     */
    protected function personaDe(Model|array $fila): ?User
    {
        $relacion = $this->relacionPersona();
        $persona = $relacion === null ? $fila : data_get($fila, $relacion);

        return $persona instanceof User ? $persona : null;
    }
}
