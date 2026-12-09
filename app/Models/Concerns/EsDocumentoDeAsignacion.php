<?php

namespace App\Models\Concerns;

use App\Services\Firma\DocumentosEnFirma;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Lo común a las entregas y recepciones de equipos y celulares.
 */
trait EsDocumentoDeAsignacion
{
    abstract public function asignacion(): BelongsTo;

    abstract public function pdfs(): MorphMany;

    /**
     * Un documento con un PDF firmado, o enviado a firma digital, ya no se puede
     * modificar ni eliminar: cambiarlo dejaría el papel firmado desactualizado.
     */
    public function estaBloqueadoPorFirma(): bool
    {
        if ($this->pdfs()->get()->contains(fn (Model $pdf): bool => method_exists($pdf, 'estaFirmado') && $pdf->estaFirmado())) {
            return true;
        }

        return app(DocumentosEnFirma::class)->envioEnCurso($this) !== null;
    }
}
