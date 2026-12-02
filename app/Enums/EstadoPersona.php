<?php

namespace App\Enums;

use App\Models\User;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Builder;

/**
 * Situación de una persona según su último movimiento (User::ultimoMovimiento):
 * activa si es una Alta, de baja si es una Baja. Un reingreso (Baja y luego
 * Alta) cuenta como activo.
 */
enum EstadoPersona: string implements HasColor, HasLabel
{
    case Activo = 'activo';
    case DeBaja = 'baja';
    case SinMovimiento = 'sin_movimiento';

    public function getLabel(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::DeBaja => 'De baja',
            self::SinMovimiento => 'Sin movimiento',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Activo => 'success',
            self::DeBaja => 'danger',
            self::SinMovimiento => 'gray',
        };
    }

    public static function deUsuario(?User $usuario): self
    {
        return match ($usuario?->ultimoMovimiento?->tipo) {
            'Alta' => self::Activo,
            'Baja' => self::DeBaja,
            default => self::SinMovimiento,
        };
    }

    /**
     * @param  Builder<User>  $usuarios
     * @return Builder<User>
     */
    public function filtrar(Builder $usuarios): Builder
    {
        return match ($this) {
            self::Activo => $usuarios->whereHas('ultimoMovimiento', fn (Builder $query): Builder => $query->where('tipo', 'Alta')),
            self::DeBaja => $usuarios->whereHas('ultimoMovimiento', fn (Builder $query): Builder => $query->where('tipo', 'Baja')),
            self::SinMovimiento => $usuarios->whereDoesntHave('movimientos'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function opciones(): array
    {
        $opciones = [];

        foreach (self::cases() as $estado) {
            $opciones[$estado->value] = $estado->getLabel();
        }

        return $opciones;
    }
}
