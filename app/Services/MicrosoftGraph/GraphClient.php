<?php

namespace App\Services\MicrosoftGraph;

use App\Exceptions\MicrosoftGraph\GraphAutenticacionException;
use App\Exceptions\MicrosoftGraph\GraphPermisoException;
use App\Exceptions\MicrosoftGraph\GraphSolicitudException;
use Generator;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

/**
 * Lecturas a Microsoft Graph: solo GET, con paginación y reintentos.
 * Este cliente no tiene métodos de escritura a propósito.
 *
 * Una instancia por petición o trabajo: la corrida comparte conexión y token.
 */
#[Scoped]
class GraphClient
{
    /**
     * Códigos que se reintentan con espera, respetando Retry-After.
     *
     * @var list<int>
     */
    private const REINTENTABLES = [429, 503, 504];

    private ?ConexionGraph $conexion = null;

    public function __construct(private readonly GraphTokenProvider $tokens) {}

    public function usar(ConexionGraph $conexion): static
    {
        $this->conexion = $conexion;

        return $this;
    }

    /**
     * Recorre todas las páginas siguiendo `@odata.nextLink`. Cada elemento es
     * la lista `value` de una página. Si una página falla tras los reintentos,
     * lanza la excepción: lo ya entregado sigue siendo válido.
     *
     * @param  array<string, string|int>  $query
     * @param  array<string, string>  $cabeceras
     * @return Generator<int, list<array<string, mixed>>>
     *
     * @throws GraphAutenticacionException|GraphPermisoException|GraphSolicitudException
     */
    public function paginas(string $ruta, array $query = [], array $cabeceras = []): Generator
    {
        $url = $this->urlBase().'/'.ltrim($ruta, '/');
        $parametros = $query;

        while ($url !== null) {
            $respuesta = $this->get($url, $parametros, $cabeceras);

            yield array_values((array) ($respuesta->json('value') ?? []));

            // La clave lleva un punto: json('@odata.nextLink') la leería como anidada.
            $siguiente = ((array) $respuesta->json())['@odata.nextLink'] ?? null;
            $url = is_string($siguiente) && $siguiente !== '' ? $siguiente : null;
            $parametros = [];
        }
    }

    /**
     * @param  array<string, string|int>  $query
     * @param  array<string, string>  $cabeceras
     *
     * @throws GraphAutenticacionException|GraphPermisoException|GraphSolicitudException
     */
    public function get(string $url, array $query = [], array $cabeceras = []): Response
    {
        $conexion = $this->conexion ?? throw new GraphAutenticacionException('No hay conexión configurada.', 'sin_conexion');

        $maximo = max(0, (int) config('services.msgraph.reintentos', 4));
        $intento = 0;
        $tokenRenovado = false;

        while (true) {
            $token = $this->tokens->token($conexion);

            try {
                $respuesta = Http::withToken($token)
                    ->acceptJson()
                    ->withHeaders($cabeceras)
                    ->timeout((int) config('services.msgraph.timeout_solicitud', 30))
                    ->connectTimeout(10)
                    ->get($url, $query);
            } catch (ConnectionException) {
                if ($intento++ < $maximo) {
                    $this->esperar($intento, null);

                    continue;
                }

                throw new GraphSolicitudException('No se pudo conectar con Microsoft Graph tras varios intentos.', 'conexion');
            }

            if ($respuesta->successful()) {
                return $respuesta;
            }

            $estado = $respuesta->status();

            if ($estado === 401 && ! $tokenRenovado) {
                $tokenRenovado = true;
                $this->tokens->token($conexion, renovar: true);

                continue;
            }

            if ($estado === 401) {
                throw new GraphAutenticacionException('Microsoft Graph rechazó el token dos veces (401).', 'http_401', 401, $this->requestId($respuesta));
            }

            if ($estado === 403) {
                throw new GraphPermisoException(
                    'Microsoft Graph respondió 403: falta el permiso de aplicación (LicenseAssignment.Read.All, User.Read.All) o el consentimiento de un administrador.',
                    'http_403',
                    403,
                    $this->requestId($respuesta),
                );
            }

            if (in_array($estado, self::REINTENTABLES, true) && $intento++ < $maximo) {
                $this->esperar($intento, $respuesta->header('Retry-After'));

                continue;
            }

            throw new GraphSolicitudException(
                $this->mensajeError($respuesta),
                $estado === 429 ? 'throttling' : "http_{$estado}",
                $estado,
                $this->requestId($respuesta),
            );
        }
    }

    private function esperar(int $intento, ?string $retryAfter): void
    {
        $tope = max(1, (int) config('services.msgraph.espera_maxima_reintento', 60));
        $segundos = is_numeric($retryAfter) ? (int) $retryAfter : 2 ** $intento;

        Sleep::for(min(max($segundos, 1), $tope))->seconds();
    }

    private function urlBase(): string
    {
        return rtrim((string) config('services.msgraph.base_url'), '/');
    }

    private function requestId(Response $respuesta): ?string
    {
        return $respuesta->header('request-id') ?: $respuesta->header('client-request-id') ?: null;
    }

    private function mensajeError(Response $respuesta): string
    {
        $codigo = (string) ($respuesta->json('error.code') ?? '');
        $mensaje = (string) ($respuesta->json('error.message') ?? '');
        $base = $respuesta->status() === 429
            ? 'Microsoft Graph limitó las solicitudes (429) y se agotaron los reintentos.'
            : "Microsoft Graph respondió HTTP {$respuesta->status()}.";

        $detalle = trim($codigo.($mensaje !== '' ? ": {$mensaje}" : ''));

        return Str::limit($detalle !== '' ? "{$base} {$detalle}" : $base, 480);
    }
}
