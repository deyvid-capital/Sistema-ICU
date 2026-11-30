<?php

namespace Tests\Feature\MicrosoftGraph;

/**
 * Certificado autofirmado generado en la prueba: no hay archivos de clave en el repositorio.
 */
trait GeneraCertificados
{
    /**
     * @return array{certificado: string, clave: string, pem: string, pfx: string, huella: string}
     */
    protected function certificadoDePrueba(?string $password = null, int $dias = 365): array
    {
        $clave = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $solicitud = openssl_csr_new(['commonName' => 'ICU Pruebas'], $clave, ['digest_alg' => 'sha256']);
        $x509 = openssl_csr_sign($solicitud, null, $clave, $dias, ['digest_alg' => 'sha256']);

        openssl_x509_export($x509, $certificadoPem);
        openssl_pkey_export($clave, $clavePem);
        openssl_pkcs12_export($x509, $pfx, $clave, (string) $password);

        return [
            'certificado' => $certificadoPem,
            'clave' => $clavePem,
            'pem' => $certificadoPem.$clavePem,
            'pfx' => $pfx,
            'huella' => strtoupper(openssl_x509_fingerprint($x509, 'sha1')),
        ];
    }
}
