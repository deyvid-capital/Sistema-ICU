<?php

namespace App\Exceptions\MicrosoftGraph;

use RuntimeException;
use Throwable;

/**
 * Error al hablar con Microsoft Graph o con Entra ID. El mensaje nunca lleva
 * el token, el secreto ni la cabecera Authorization.
 */
class GraphException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $codigo = 'graph',
        public readonly ?int $estadoHttp = null,
        public readonly ?string $requestId = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * Si es verdadero, la corrida entera se detiene (token, 401 repetido, 403).
     */
    public function detieneCorrida(): bool
    {
        return false;
    }
}
