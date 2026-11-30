<?php

namespace App\Services\MicrosoftGraph;

use Carbon\CarbonImmutable;
use SensitiveParameter;

/**
 * Certificado X.509 y su clave privada, ya validados, listos para firmar la
 * aserción de cliente. Solo vive en memoria.
 */
final readonly class CertificadoGraph
{
    public function __construct(
        public string $certificadoPem,
        #[SensitiveParameter] public string $clavePrivadaPem,
        public string $huella,
        public ?CarbonImmutable $venceEn,
        public ?string $sujeto,
    ) {}

    /**
     * Thumbprint SHA-1 en base64url: la cabecera `x5t` que Entra espera.
     */
    public function x5t(): string
    {
        return rtrim(strtr(base64_encode((string) hex2bin($this->huella)), '+/', '-_'), '=');
    }

    public function vigente(): bool
    {
        return $this->venceEn === null || $this->venceEn->isFuture();
    }
}
