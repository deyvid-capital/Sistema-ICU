<?php

namespace SistemaIcu\Documentacion\Filament\Pages;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Collection;
use SistemaIcu\Documentacion\Contenido\Capitulo;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contenido\Pagina;
use SistemaIcu\Documentacion\Filament\Concerns\DescargaGuiaEnPdf;

/**
 * Portada de la guía: índice de capítulos y páginas visibles, al estilo de
 * una documentación (sin tarjetas sueltas dentro de secciones vacías).
 */
class Inicio extends Page
{
    use DescargaGuiaEnPdf;

    protected string $view = 'documentacion-icu::pages.inicio';

    protected static ?string $slug = '/';

    protected static ?string $title = 'Guía de usuario';

    protected static bool $shouldRegisterNavigation = false;

    public function getSubheading(): ?string
    {
        return null;
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->descargarPdfAction('descargarPdfGuia', 'Descargar mi guía en PDF')
                ->visible(fn (): bool => $this->capitulosPorGrupo()->isNotEmpty()),
        ];
    }

    /**
     * @return Collection<string, Collection<string, Capitulo>> grupo => capítulos
     */
    public function capitulosPorGrupo(): Collection
    {
        $usuario = Filament::auth()->user();

        if (! $usuario instanceof User) {
            return collect();
        }

        return app(Guia::class)
            ->visiblesPara($usuario)
            ->groupBy(fn (Capitulo $capitulo): string => $capitulo->grupo ?? 'General', preserveKeys: true);
    }

    /**
     * @return list<Pagina>
     */
    public function paginasVisibles(Capitulo $capitulo): array
    {
        $usuario = Filament::auth()->user();

        if (! $usuario instanceof User) {
            return [];
        }

        return $capitulo->paginasVisiblesPara($usuario);
    }

    public function urlDeCapitulo(Capitulo $capitulo): string
    {
        $usuario = Filament::auth()->user();

        if (! $usuario instanceof User) {
            return VerPagina::getUrl(['capitulo' => $capitulo->slug]);
        }

        $primera = $capitulo->paginaVisible($usuario);

        return VerPagina::getUrl([
            'capitulo' => $capitulo->slug,
            'pagina' => $primera?->slug,
        ]);
    }

    public function urlDePagina(Capitulo $capitulo, Pagina $pagina): string
    {
        return VerPagina::getUrl([
            'capitulo' => $capitulo->slug,
            'pagina' => $pagina->slug,
        ]);
    }
}
