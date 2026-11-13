<?php

namespace SistemaIcu\Documentacion\Contenido;

use Illuminate\Foundation\Auth\User;

/**
 * Regla única de visibilidad de la guía: un capítulo o sección sin permisos
 * declarados lo ve cualquier usuario del panel; si declara alguno, basta con
 * tener uno de ellos. Son los mismos permisos de Roles y permisos (Shield).
 */
final class Permisos
{
    /**
     * @param  list<string>  $permisos
     */
    public static function tieneAlguno(User $usuario, array $permisos): bool
    {
        if ($permisos === []) {
            return true;
        }

        return array_any($permisos, fn (string $permiso): bool => $usuario->can($permiso));
    }

    /**
     * @return list<string>
     */
    public static function normalizar(mixed $permisos): array
    {
        return array_values(array_filter((array) $permisos, fn (mixed $permiso): bool => is_string($permiso) && $permiso !== ''));
    }
}
