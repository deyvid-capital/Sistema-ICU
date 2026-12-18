<?php

namespace SistemaIcu\Documentacion\Contenido;

use BackedEnum;
use Illuminate\Foundation\Auth\User;

/**
 * Un capítulo de la guía: un módulo del menú con sus páginas.
 * Vive en docs/<nn>-<slug>/ con un index.md.
 */
final readonly class Capitulo
{
    /**
     * @param  list<string>  $permisos  Basta con tener uno; vacío = cualquier usuario del panel.
     * @param  list<Pagina>  $paginas
     */
    public function __construct(
        public string $slug,
        public string $titulo,
        public ?string $grupo,
        public string|BackedEnum|null $icono,
        public int $orden,
        public ?string $resumen,
        public array $permisos,
        public array $paginas,
        public string $carpeta,
        public string $carpetaRelativa,
    ) {}

    /**
     * Visible si el usuario tiene el permiso del capítulo y puede ver al menos una página.
     */
    public function esVisiblePara(User $usuario): bool
    {
        return Permisos::tieneAlguno($usuario, $this->permisos)
            && $this->paginasVisiblesPara($usuario) !== [];
    }

    /**
     * @return list<Pagina>
     */
    public function paginasVisiblesPara(User $usuario): array
    {
        if (! Permisos::tieneAlguno($usuario, $this->permisos)) {
            return [];
        }

        return array_values(array_filter(
            $this->paginas,
            fn (Pagina $pagina): bool => $pagina->esVisiblePara($usuario),
        ));
    }

    /**
     * La página pedida si el usuario puede verla; sin slug, la primera visible.
     */
    public function paginaVisible(User $usuario, ?string $slug = null): ?Pagina
    {
        $visibles = $this->paginasVisiblesPara($usuario);

        if ($slug === null) {
            return $visibles[0] ?? null;
        }

        return array_find($visibles, fn (Pagina $pagina): bool => $pagina->slug === $slug);
    }
}
