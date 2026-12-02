<?php

namespace App\Support\Informes;

use BackedEnum;
use Carbon\CarbonInterface;
use Closure;
use Filament\Support\Contracts\HasLabel;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * Definición única de una columna de informe: la misma instancia arma la
 * columna de la tabla y la celda del CSV, para que nunca se desfasen.
 *
 * Sin `valor()`, el dato sale de `$nombre` con notación de puntos (relaciones
 * incluidas), igual que una TextColumn de Filament.
 */
final class ColumnaDeInforme
{
    private ?Closure $valor = null;

    private bool $esFecha = false;

    private bool $enZonaHoraria = false;

    private bool $esBooleano = false;

    private bool $esBadge = false;

    private bool $esLista = false;

    private ?Closure $color = null;

    /** @var bool|list<string> */
    private bool|array $buscable = false;

    /** @var bool|list<string> */
    private bool|array $ordenable = false;

    private bool $ocultaPorDefecto = false;

    private function __construct(
        public readonly string $nombre,
        public readonly string $etiqueta,
    ) {}

    public static function make(string $nombre, string $etiqueta): self
    {
        return new self($nombre, $etiqueta);
    }

    /**
     * @param  Closure(Model|array<string, mixed>): mixed  $valor
     */
    public function valor(Closure $valor): self
    {
        $this->valor = $valor;

        return $this;
    }

    /**
     * `dd/mm/aaaa`. Las fechas con hora se pasan antes a la hora de Bolivia.
     */
    public function fecha(bool $enZonaHoraria = false): self
    {
        $this->esFecha = true;
        $this->enZonaHoraria = $enZonaHoraria;

        return $this;
    }

    public function booleano(): self
    {
        $this->esBooleano = true;

        return $this;
    }

    /**
     * @param  (Closure(mixed): string)|null  $color  Sin color, los enum usan su propio HasColor.
     */
    public function badge(?Closure $color = null): self
    {
        $this->esBadge = true;
        $this->color = $color;

        return $this;
    }

    /**
     * Varios valores en la misma celda: uno por línea en la tabla y en el CSV.
     */
    public function lista(): self
    {
        $this->esLista = true;

        return $this;
    }

    /**
     * @param  bool|list<string>  $columnas
     */
    public function buscable(bool|array $columnas = true): self
    {
        $this->buscable = $columnas;

        return $this;
    }

    /**
     * @param  bool|list<string>  $columnas
     */
    public function ordenable(bool|array $columnas = true): self
    {
        $this->ordenable = $columnas;

        return $this;
    }

    /**
     * Fuera de la vista por defecto: se activa desde el selector de columnas.
     * El CSV la incluye igual.
     */
    public function oculta(): self
    {
        $this->ocultaPorDefecto = true;

        return $this;
    }

    /**
     * @param  Model|array<string, mixed>  $fila
     */
    public function valorDe(Model|array $fila): mixed
    {
        return $this->valor !== null
            ? ($this->valor)($fila)
            : data_get($fila, $this->nombre);
    }

    /**
     * Celda del CSV: texto plano ya formateado, o un número tal cual.
     *
     * @param  Model|array<string, mixed>  $fila
     */
    public function textoDe(Model|array $fila): string|int|float
    {
        $valor = $this->valorDe($fila);

        return match (true) {
            $valor === null => '',
            is_array($valor) => implode("\n", array_map('strval', $valor)),
            is_bool($valor) => $valor ? 'Sí' : 'No',
            $valor instanceof CarbonInterface => $this->formatearFecha($valor),
            $valor instanceof HasLabel => (string) $valor->getLabel(),
            $valor instanceof BackedEnum => (string) $valor->value,
            is_int($valor), is_float($valor) => $valor,
            default => (string) $valor,
        };
    }

    public function columnaDeTabla(): TextColumn
    {
        $columna = TextColumn::make($this->nombre)
            ->label($this->etiqueta)
            ->placeholder('—')
            ->toggleable(isToggledHiddenByDefault: $this->ocultaPorDefecto);

        if ($this->valor !== null) {
            $columna->state(fn (Model|array $record): mixed => ($this->valor)($record));
        }

        if ($this->esFecha) {
            $columna->formatStateUsing(fn (mixed $state): string => $state instanceof CarbonInterface ? $this->formatearFecha($state) : (string) $state);
        }

        if ($this->esBooleano) {
            $columna->formatStateUsing(fn (mixed $state): string => $state ? 'Sí' : 'No');
        }

        if ($this->esLista) {
            $columna->listWithLineBreaks();
        }

        if ($this->esBadge) {
            $columna->badge();

            if ($this->color !== null) {
                $columna->color($this->color);
            }
        }

        if ($this->buscable !== false) {
            $columna->searchable($this->buscable === true ? true : $this->buscable);
        }

        if ($this->ordenable !== false) {
            $columna->sortable($this->ordenable === true ? true : $this->ordenable);
        }

        return $columna;
    }

    private function formatearFecha(CarbonInterface $fecha): string
    {
        if ($this->enZonaHoraria) {
            $fecha = $fecha->copy()->timezone(config('app.display_timezone'));
        }

        return $fecha->format('d/m/Y');
    }
}
