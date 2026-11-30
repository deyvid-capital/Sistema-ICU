<?php

namespace App\Services\MicrosoftGraph;

use App\Enums\ModoCredencialGraph;
use SensitiveParameter;

/**
 * Datos ya resueltos para pedir un token de aplicación.
 */
final readonly class ConexionGraph
{
    public function __construct(
        public string $tenantId,
        public string $clientId,
        public string $dominio,
        public ModoCredencialGraph $modo,
        public ?CertificadoGraph $certificado = null,
        #[SensitiveParameter] public ?string $clientSecret = null,
    ) {}

    /**
     * Identifica la credencial sin exponerla, para no reutilizar un token de otra.
     */
    public function huellaCache(): string
    {
        return hash('sha256', implode('|', [
            $this->tenantId,
            $this->clientId,
            $this->modo->value,
            $this->certificado?->huella ?? '',
            hash('sha256', (string) $this->clientSecret),
        ]));
    }
}
