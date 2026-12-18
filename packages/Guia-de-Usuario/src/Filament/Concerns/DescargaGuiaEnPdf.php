<?php

namespace SistemaIcu\Documentacion\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Foundation\Auth\User;
use SistemaIcu\Documentacion\Pdf\GuiaPdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Acciones de "Descargar PDF" de las páginas de la guía. El PDF trae solo lo
 * que el usuario puede ver (ver GuiaPdf).
 */
trait DescargaGuiaEnPdf
{
    /**
     * @param  string|null  $capitulo  Slug del capítulo, o null para toda la guía del usuario.
     */
    protected function descargarPdfAction(string $nombre, string $etiqueta, ?string $capitulo = null): Action
    {
        return Action::make($nombre)
            ->label($etiqueta)
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(fn (): ?StreamedResponse => $this->descargarPdf($capitulo));
    }

    /**
     * Si el PDF ya existe se descarga en el momento; si no, se genera en cola
     * y se avisa por la campana.
     */
    protected function descargarPdf(?string $capitulo): ?StreamedResponse
    {
        $usuario = Filament::auth()->user();
        $pdf = app(GuiaPdf::class);

        abort_unless($usuario instanceof User && $pdf->contenido($usuario, $capitulo) !== null, 404);

        if ($pdf->listo($usuario, $capitulo)) {
            return $pdf->descargar($usuario, $capitulo);
        }

        $pdf->pedir($usuario, $capitulo);

        Notification::make()
            ->info()
            ->title('Estamos preparando tu PDF')
            ->body('Puede tardar un par de minutos. Te avisaremos por la campana cuando esté listo para descargar.')
            ->send();

        return null;
    }
}
