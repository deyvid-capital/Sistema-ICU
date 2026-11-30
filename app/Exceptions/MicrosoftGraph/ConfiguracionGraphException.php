<?php

namespace App\Exceptions\MicrosoftGraph;

/**
 * La integración está desactivada o le falta un dato para pedir el token.
 */
class ConfiguracionGraphException extends GraphException
{
    public function detieneCorrida(): bool
    {
        return true;
    }
}
