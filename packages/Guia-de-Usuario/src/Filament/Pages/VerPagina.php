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
use SistemaIcu\Documentacion\Contenido\Pagina;
use SistemaIcu\Documentacion\Filament\Concerns\DescargaGuiaEnPdf;

/**
 * Una página de la guía. Lo que el usuario no puede ver responde 404.
 * La comprobación se repite en cada petición de Livewire, no solo al montar.
 */
class VerPagina extends Page
{
    use DescargaGuiaEnPdf;

    protected string $view = 'documentacion-icu::pages.ver-pagina';

    protected static ?string $slug = '{capitulo}/{pagina?}';

    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public string $capitulo = '';

    #[Locked]
    public ?string $pagina = null;

    public function mount(string $capitulo, ?string $pagina = null): void
    {
        $this->capitulo = $capitulo;
        $this->pagina = $pagina;

        $activa = $this->paginaActiva();

        // Una sola URL canónica por página (R14).
        if ($pagina === null) {
            $this->redirect(static::getUrl([
                'capitulo' => $capitulo,
                'pagina' => $activa->slug,
            ]), navigate: true);
        }
    }

    public function getTitle(): string|Htmlable
    {
        return $this->paginaActiva()->titulo;
    }

    public function getSubheading(): ?string
    {
        return $this->paginaActiva()->resumen;
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        $capitulo = $this->capituloActivo();
        $pagina = $this->paginaActiva();

        $migas = [Inicio::getUrl() => 'Guía de usuario'];

        // No repetir el grupo si coincide con el título del capítulo (V1).
        if (filled($capitulo->grupo) && $capitulo->grupo !== $capitulo->titulo) {
            $migas[] = $capitulo->grupo;
        }

        $migas[] = $capitulo->titulo;
        $migas[] = $pagina->titulo;

        return $migas;
    }

    public function capituloActivo(): Capitulo
    {
        return app(Guia::class)->capituloVisible($this->usuario(), $this->capitulo) ?? abort(404);
    }

    public function paginaActiva(): Pagina
    {
        return $this->capituloActivo()->paginaVisible($this->usuario(), $this->pagina) ?? abort(404);
    }

    /**
     * @return list<array{nivel: int, texto: string, ancla: string}>
     */
    public function subtitulos(): array
    {
        return $this->paginaActiva()->subtitulos();
    }

    /**
     * @return array{anterior: ?array{titulo: string, url: string}, siguiente: ?array{titulo: string, url: string}}
     */
    public function anteriorYSiguiente(): array
    {
        $enlaces = app(Guia::class)->anteriorYSiguiente($this->usuario(), $this->paginaActiva());

        return [
            'anterior' => $this->conUrl($enlaces['anterior']),
            'siguiente' => $this->conUrl($enlaces['siguiente']),
        ];
    }

    /**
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

    /**
     * @param  ?array{titulo: string, capitulo: string, pagina: string}  $enlace
     * @return ?array{titulo: string, url: string}
     */
    private function conUrl(?array $enlace): ?array
    {
        if ($enlace === null) {
            return null;
        }

        return [
            'titulo' => $enlace['titulo'],
            'url' => static::getUrl([
                'capitulo' => $enlace['capitulo'],
                'pagina' => $enlace['pagina'],
            ]),
        ];
    }

    private function usuario(): User
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User ? $usuario : abort(404);
    }
}
