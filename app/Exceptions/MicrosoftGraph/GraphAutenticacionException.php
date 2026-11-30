<?php

namespace App\Exceptions\MicrosoftGraph;

/**
 * No se obtuvo un token de aplicación o Microsoft lo rechazó dos veces (401).
 */
class GraphAutenticacionException extends GraphException
{
    public function detieneCorrida(): bool
    {
        return true;
    }
}
