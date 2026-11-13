<?php

namespace SistemaIcu\Documentacion\Filament\Pages;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Collection;
use SistemaIcu\Documentacion\Contenido\Capitulo;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Filament\Concerns\DescargaGuiaEnPdf;

/**
 * Portada de la guía: los capítulos que el usuario puede ver, por módulo.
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
        return 'Cómo usar el Sistema ICU, paso a paso. Verás los módulos a los que tienes acceso.';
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
}
