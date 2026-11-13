<?php

namespace SistemaIcu\Documentacion\Contenido;

use BackedEnum;
use Illuminate\Foundation\Auth\User;

/**
 * Un capítulo de la guía: un ítem del menú lateral con sus secciones (pestañas).
 * Se define en docs/<slug>/capitulo.php del paquete.
 */
final readonly class Capitulo
{
    /**
     * @param  list<string>  $permisos  Basta con tener uno; vacío = cualquier usuario del panel.
     * @param  list<Seccion>  $secciones
     */
    public function __construct(
        public string $slug,
        public string $titulo,
        public ?string $grupo,
        public string|BackedEnum|null $icono,
        public int $orden,
        public ?string $resumen,
        public array $permisos,
        public array $secciones,
    ) {}

    /**
     * Visible si el usuario tiene el permiso del capítulo y puede ver al menos una sección.
     */
    public function esVisiblePara(User $usuario): bool
    {
        return Permisos::tieneAlguno($usuario, $this->permisos)
            && $this->seccionesVisiblesPara($usuario) !== [];
    }

    /**
     * @return list<Seccion>
     */
    public function seccionesVisiblesPara(User $usuario): array
    {
        if (! Permisos::tieneAlguno($usuario, $this->permisos)) {
            return [];
        }

        return array_values(array_filter(
            $this->secciones,
            fn (Seccion $seccion): bool => $seccion->esVisiblePara($usuario),
        ));
    }

    /**
     * La sección pedida si el usuario puede verla; sin slug, la primera visible.
     */
    public function seccionVisible(User $usuario, ?string $slug = null): ?Seccion
    {
        $visibles = $this->seccionesVisiblesPara($usuario);

        if ($slug === null) {
            return $visibles[0] ?? null;
        }

        return array_find($visibles, fn (Seccion $seccion): bool => $seccion->slug === $slug);
    }
}
