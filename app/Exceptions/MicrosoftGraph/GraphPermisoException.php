<?php

namespace App\Exceptions\MicrosoftGraph;

/**
 * Microsoft respondió 403: falta el permiso de aplicación o el consentimiento.
 */
class GraphPermisoException extends GraphException
{
    public function detieneCorrida(): bool
    {
        return true;
    }
}
