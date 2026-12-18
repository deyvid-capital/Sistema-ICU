<?php

namespace SistemaIcu\Documentacion\Http\Controllers;

use Filament\Notifications\Notification;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use SistemaIcu\Documentacion\Filament\Pages\Inicio;
use SistemaIcu\Documentacion\Pdf\GuiaPdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga la guía en PDF del usuario en sesión (el enlace de la campana).
 *
 * El archivo se busca por lo que ese usuario puede ver ahora, no por un
 * identificador de la URL. Si el contenido o sus permisos cambiaron desde
 * que se generó, se prepara uno nuevo en vez de entregar el viejo.
 */
class DescargarGuiaPdfController
{
    public function __invoke(Request $request, GuiaPdf $pdf, ?string $capitulo = null): StreamedResponse|RedirectResponse
    {
        $usuario = $request->user();

        abort_unless($usuario instanceof User && $pdf->contenido($usuario, $capitulo) !== null, 404);

        if ($pdf->listo($usuario, $capitulo)) {
            return $pdf->descargar($usuario, $capitulo);
        }

        $pdf->pedir($usuario, $capitulo);

        Notification::make()
            ->info()
            ->title('Estamos preparando tu PDF')
            ->body('La guía cambió desde que la pediste. Te avisaremos por la campana cuando la nueva esté lista.')
            ->send();

        return redirect()->to(Inicio::getUrl(panel: 'guia'));
    }
}
