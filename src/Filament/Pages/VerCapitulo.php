<?php

namespace SistemaIcu\Documentacion\Filament\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Auth\User;
use Livewire\Attributes\Locked;
use SistemaIcu\Documentacion\Contenido\Capitulo;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contenido\Seccion;
use SistemaIcu\Documentacion\Filament\Concerns\DescargaGuiaEnPdf;

/**
 * Un capítulo de la guía con sus secciones como pestañas.
 *
 * Lo que el usuario no puede ver no existe para él: un capítulo o sección
 * sin permiso responde 404, igual que uno que no existe. La comprobación se
 * repite en cada petición de Livewire, no solo al montar.
 */
class VerCapitulo extends Page
{
    use DescargaGuiaEnPdf;

    protected string $view = 'documentacion-icu::pages.ver-capitulo';

    protected static ?string $slug = 'capitulos/{capitulo}/{seccion?}';

    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public string $capitulo = '';

    #[Locked]
    public ?string $seccion = null;

    public function mount(string $capitulo, ?string $seccion = null): void
    {
        $this->capitulo = $capitulo;
        $this->seccion = $seccion;

        $this->seccionActiva();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->capituloActivo()->titulo;
    }

    public function getSubheading(): ?string
    {
        return $this->capituloActivo()->resumen;
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        $capitulo = $this->capituloActivo();

        return array_filter([
            Inicio::getUrl() => 'Guía de usuario',
            $capitulo->grupo,
            $capitulo->titulo,
        ]);
    }

    public function capituloActivo(): Capitulo
    {
        return app(Guia::class)->capituloVisible($this->usuario(), $this->capitulo) ?? abort(404);
    }

    public function seccionActiva(): Seccion
    {
        return $this->capituloActivo()->seccionVisible($this->usuario(), $this->seccion) ?? abort(404);
    }

    /**
     * @return list<Seccion>
     */
    public function seccionesVisibles(): array
    {
        return $this->capituloActivo()->seccionesVisiblesPara($this->usuario());
    }

    /**
     * Todos pueden descargar el PDF de lo que ven.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                $this->descargarPdfAction('descargarPdfCapitulo', 'Este capítulo', $this->capitulo),
                $this->descargarPdfAction('descargarPdfGuia', 'Toda mi guía'),
            ])
                ->label('Descargar PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('info')
                ->button(),
        ];
    }

    public function urlDeSeccion(Seccion $seccion): string
    {
        return static::getUrl(['capitulo' => $this->capitulo, 'seccion' => $seccion->slug]);
    }

    private function usuario(): User
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User ? $usuario : abort(404);
    }
}
