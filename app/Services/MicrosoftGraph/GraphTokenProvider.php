<?php

namespace App\Services\MicrosoftGraph;

use App\Enums\ModoCredencialGraph;
use App\Exceptions\MicrosoftGraph\GraphAutenticacionException;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Pide el token de aplicación (client credentials) con el certificado o el
 * secreto. El token solo vive en memoria durante la corrida.
 *
 * Una instancia por petición o trabajo: la corrida comparte conexión y token.
 */
#[Scoped]
class GraphTokenProvider
{
    public const SCOPE = 'https://graph.microsoft.com/.default';

    /**
     * @var array<string, array{token: string, expira: int}>
     */
    private array $tokens = [];

    /**
     * @throws GraphAutenticacionException
     */
    public function token(ConexionGraph $conexion, bool $renovar = false): string
    {
        $clave = $conexion->huellaCache();
        $guardado = $this->tokens[$clave] ?? null;

        if (! $renovar && $guardado !== null && $guardado['expira'] > time() + 60) {
            return $guardado['token'];
        }

        $respuesta = $this->solicitar($conexion);
        $token = (string) $respuesta->json('access_token');

        if ($token === '') {
            throw new GraphAutenticacionException('Entra ID no devolvió un token.', 'token');
        }

        $this->tokens[$clave] = [
            'token' => $token,
            'expira' => time() + (int) ($respuesta->json('expires_in') ?? 3599),
        ];

        return $token;
    }

    public function olvidar(): void
    {
        $this->tokens = [];
    }

    /**
     * Permisos de aplicación (`roles`) que trae el token. Solo informativo.
     *
     * @return list<string>
     */
    public function roles(string $token): array
    {
        $partes = explode('.', $token);

        if (count($partes) < 2) {
            return [];
        }

        $carga = json_decode((string) base64_decode(strtr($partes[1], '-_', '+/')), true);

        return array_values(array_filter((array) ($carga['roles'] ?? []), 'is_string'));
    }

    /**
     * @throws GraphAutenticacionException
     */
    private function solicitar(ConexionGraph $conexion): Response
    {
        $url = $this->urlToken($conexion);

        $formulario = [
            'client_id' => $conexion->clientId,
            'scope' => self::SCOPE,
            'grant_type' => 'client_credentials',
        ];

        if ($conexion->modo === ModoCredencialGraph::Certificado) {
            $formulario['client_assertion_type'] = 'urn:ietf:params:oauth:client-assertion-type:jwt-bearer';
            $formulario['client_assertion'] = $this->asercion($conexion, $url);
        } else {
            $formulario['client_secret'] = (string) $conexion->clientSecret;
        }

        try {
            $respuesta = Http::asForm()
                ->acceptJson()
                ->timeout((int) config('services.msgraph.timeout_solicitud', 30))
                ->connectTimeout(10)
                ->post($url, $formulario);
        } catch (ConnectionException) {
            throw new GraphAutenticacionException('No se pudo conectar con Entra ID (login.microsoftonline.com).', 'token_conexion');
        }

        if ($respuesta->failed()) {
            throw new GraphAutenticacionException(
                $this->mensajeError($respuesta),
                (string) ($respuesta->json('error') ?: 'token'),
                $respuesta->status(),
                $respuesta->json('correlation_id') ?: $respuesta->header('x-ms-request-id') ?: null,
            );
        }

        return $respuesta;
    }

    private function urlToken(ConexionGraph $conexion): string
    {
        return rtrim((string) config('services.msgraph.login_url'), '/').'/'.$conexion->tenantId.'/oauth2/v2.0/token';
    }

    /**
     * JWT firmado con la clave del certificado (RS256 + x5t), válido 10 minutos.
     */
    private function asercion(ConexionGraph $conexion, string $audiencia): string
    {
        $certificado = $conexion->certificado;

        if ($certificado === null) {
            throw new GraphAutenticacionException('No hay certificado para firmar la solicitud.', 'sin_certificado');
        }

        $ahora = time();

        $cabecera = ['alg' => 'RS256', 'typ' => 'JWT', 'x5t' => $certificado->x5t()];
        $carga = [
            'aud' => $audiencia,
            'iss' => $conexion->clientId,
            'sub' => $conexion->clientId,
            'jti' => (string) Str::uuid(),
            'nbf' => $ahora,
            'iat' => $ahora,
            'exp' => $ahora + 600,
        ];

        $sinFirma = $this->base64Url((string) json_encode($cabecera)).'.'.$this->base64Url((string) json_encode($carga));

        if (! openssl_sign($sinFirma, $firma, $certificado->clavePrivadaPem, OPENSSL_ALGO_SHA256)) {
            throw new GraphAutenticacionException('No se pudo firmar la solicitud con el certificado.', 'firma_certificado');
        }

        return $sinFirma.'.'.$this->base64Url($firma);
    }

    private function base64Url(string $valor): string
    {
        return rtrim(strtr(base64_encode($valor), '+/', '-_'), '=');
    }

    /**
     * Primera línea de `error_description` (trae el código AADSTS), sin secretos.
     */
    private function mensajeError(Response $respuesta): string
    {
        $descripcion = (string) ($respuesta->json('error_description') ?? '');
        $primera = trim(strtok($descripcion, "\r\n") ?: '');

        if ($primera === '') {
            return "Entra ID rechazó la solicitud de token (HTTP {$respuesta->status()}).";
        }

        return Str::limit($primera, 300);
    }
}
