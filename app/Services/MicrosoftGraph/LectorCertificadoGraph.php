<?php

namespace App\Services\MicrosoftGraph;

use App\Exceptions\MicrosoftGraph\CertificadoGraphInvalidoException;
use Carbon\CarbonImmutable;
use SensitiveParameter;

/**
 * Lee un `.pem` o un `.pfx`, comprueba que trae una clave privada que corresponde
 * al certificado y calcula la huella. ICU no confía en una huella escrita a mano.
 */
class LectorCertificadoGraph
{
    public const TAMANO_MAXIMO_KB = 50;

    /**
     * @var list<string>
     */
    public const EXTENSIONES = ['pem', 'pfx', 'p12'];

    public function leer(
        #[SensitiveParameter] string $contenido,
        string $extension,
        #[SensitiveParameter] ?string $password = null,
    ): CertificadoGraph {
        $extension = strtolower($extension);

        if (! in_array($extension, self::EXTENSIONES, true)) {
            throw new CertificadoGraphInvalidoException('El certificado debe ser un archivo .pem o .pfx.');
        }

        if (strlen($contenido) === 0 || strlen($contenido) > self::TAMANO_MAXIMO_KB * 1024) {
            throw new CertificadoGraphInvalidoException('El archivo está vacío o supera '.self::TAMANO_MAXIMO_KB.' KB.');
        }

        [$certificadoPem, $clavePem] = $extension === 'pem'
            ? $this->desdePem($contenido, $password)
            : $this->desdePfx($contenido, $password);

        $x509 = openssl_x509_read($certificadoPem);

        if ($x509 === false) {
            throw new CertificadoGraphInvalidoException('El archivo no contiene un certificado X.509 válido.');
        }

        $clave = openssl_pkey_get_private($clavePem);

        if ($clave === false || ! openssl_x509_check_private_key($x509, $clave)) {
            throw new CertificadoGraphInvalidoException('La clave privada no corresponde al certificado.');
        }

        $detalles = openssl_pkey_get_details($clave);

        if (($detalles['type'] ?? null) !== OPENSSL_KEYTYPE_RSA) {
            throw new CertificadoGraphInvalidoException('La clave del certificado debe ser RSA.');
        }

        $datos = openssl_x509_parse($x509) ?: [];
        $huella = strtoupper((string) openssl_x509_fingerprint($x509, 'sha1'));
        $venceEn = isset($datos['validTo_time_t'])
            ? CarbonImmutable::createFromTimestamp((int) $datos['validTo_time_t'])
            : null;

        openssl_pkey_export($clave, $clavePrivadaPem);

        return new CertificadoGraph(
            certificadoPem: $certificadoPem,
            clavePrivadaPem: (string) $clavePrivadaPem,
            huella: $huella,
            venceEn: $venceEn,
            sujeto: $datos['subject']['CN'] ?? null,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function desdePem(#[SensitiveParameter] string $contenido, #[SensitiveParameter] ?string $password): array
    {
        if (! preg_match('/-----BEGIN CERTIFICATE-----.+?-----END CERTIFICATE-----/s', $contenido, $certificado)) {
            throw new CertificadoGraphInvalidoException('El .pem no contiene un bloque CERTIFICATE.');
        }

        if (! preg_match('/-----BEGIN (?:RSA |ENCRYPTED )?PRIVATE KEY-----.+?-----END (?:RSA |ENCRYPTED )?PRIVATE KEY-----/s', $contenido, $clave)) {
            throw new CertificadoGraphInvalidoException('El .pem no contiene la clave privada. Sube el certificado junto con su clave.');
        }

        $privada = openssl_pkey_get_private($clave[0], (string) $password);

        if ($privada === false) {
            throw new CertificadoGraphInvalidoException('No se pudo abrir la clave privada. Revisa la contraseña.');
        }

        openssl_pkey_export($privada, $clavePem);

        return [$certificado[0], (string) $clavePem];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function desdePfx(#[SensitiveParameter] string $contenido, #[SensitiveParameter] ?string $password): array
    {
        $partes = [];

        if (! openssl_pkcs12_read($contenido, $partes, (string) $password)) {
            throw new CertificadoGraphInvalidoException('No se pudo abrir el .pfx. Revisa la contraseña o expórtalo con cifrado AES (los .pfx con cifrado antiguo RC2 no se pueden leer).');
        }

        if (blank($partes['cert'] ?? null) || blank($partes['pkey'] ?? null)) {
            throw new CertificadoGraphInvalidoException('El .pfx no trae el certificado y la clave privada.');
        }

        return [$partes['cert'], $partes['pkey']];
    }
}
