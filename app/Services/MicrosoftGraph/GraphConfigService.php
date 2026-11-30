<?php

namespace App\Services\MicrosoftGraph;

use App\Enums\ModoCredencialGraph;
use App\Exceptions\MicrosoftGraph\CertificadoGraphInvalidoException;
use App\Exceptions\MicrosoftGraph\ConfiguracionGraphException;
use App\Models\GraphSetting;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Resuelve la conexión con Microsoft Graph: la fila de `graph_settings` si está
 * activa; si no, el `.env` (MSGRAPH_*) solo cuando MSGRAPH_ACTIVO=true.
 */
class GraphConfigService
{
    public function __construct(
        private readonly LectorCertificadoGraph $lector,
        private readonly AlmacenCertificadoGraph $almacen,
    ) {}

    public function activa(): bool
    {
        $fila = $this->fila();

        if ($fila?->activo) {
            return true;
        }

        return (bool) config('services.msgraph.activo');
    }

    /**
     * Dominio con el que se filtran los usuarios, sin `@` y en minúsculas.
     */
    public function dominio(): string
    {
        $fila = $this->fila();
        $dominio = $fila?->activo ? $fila->dominio : config('services.msgraph.dominio');

        return self::normalizarDominio((string) ($dominio ?: 'capitalsafi.com'));
    }

    public static function normalizarDominio(string $dominio): string
    {
        return strtolower(ltrim(trim($dominio), '@'));
    }

    /**
     * @throws ConfiguracionGraphException
     */
    public function conexion(): ConexionGraph
    {
        $fila = $this->fila();

        if ($fila?->activo) {
            return $this->desdeFila($fila);
        }

        if (config('services.msgraph.activo')) {
            return $this->desdeEntorno();
        }

        throw new ConfiguracionGraphException('La integración con Microsoft 365 está desactivada.', 'inactiva');
    }

    /**
     * @throws ConfiguracionGraphException
     */
    public function desdeFila(GraphSetting $fila, ?CertificadoGraph $certificadoNuevo = null): ConexionGraph
    {
        $modo = $fila->modo_credencial ?? ModoCredencialGraph::Certificado;

        $this->exigir($fila->tenant_id, 'Falta el Id del tenant.');
        $this->exigir($fila->client_id, 'Falta el Id de la aplicación.');

        if ($modo === ModoCredencialGraph::Secreto) {
            $this->exigir($fila->tieneSecreto() ? 'si' : null, 'No hay client secret guardado.');

            return new ConexionGraph(
                tenantId: (string) $fila->tenant_id,
                clientId: (string) $fila->client_id,
                dominio: self::normalizarDominio((string) $fila->dominio),
                modo: $modo,
                clientSecret: (string) $fila->client_secret,
            );
        }

        $certificado = $certificadoNuevo ?? $this->certificadoGuardado($fila);

        return new ConexionGraph(
            tenantId: (string) $fila->tenant_id,
            clientId: (string) $fila->client_id,
            dominio: self::normalizarDominio((string) $fila->dominio),
            modo: $modo,
            certificado: $certificado,
        );
    }

    /**
     * @throws ConfiguracionGraphException
     */
    private function certificadoGuardado(GraphSetting $fila): CertificadoGraph
    {
        if (! $fila->tieneCertificado()) {
            throw new ConfiguracionGraphException('No hay certificado cargado.', 'sin_certificado');
        }

        try {
            $certificado = $this->lector->leer(
                $this->almacen->leer((string) $fila->certificado_ruta),
                $this->almacen->extension((string) $fila->certificado_ruta),
                $fila->tienePasswordCertificado() ? $fila->certificado_password : null,
            );
        } catch (CertificadoGraphInvalidoException $exception) {
            throw new ConfiguracionGraphException($exception->getMessage(), 'certificado_invalido');
        } catch (Throwable) {
            throw new ConfiguracionGraphException('No se pudo leer el certificado guardado. Vuelve a subirlo.', 'certificado_invalido');
        }

        if (! $certificado->vigente()) {
            throw new ConfiguracionGraphException('El certificado cargado está vencido.', 'certificado_vencido');
        }

        return $certificado;
    }

    /**
     * @throws ConfiguracionGraphException
     */
    private function desdeEntorno(): ConexionGraph
    {
        $config = config('services.msgraph');

        $this->exigir($config['tenant_id'] ?? null, 'Falta MSGRAPH_TENANT_ID.');
        $this->exigir($config['client_id'] ?? null, 'Falta MSGRAPH_CLIENT_ID.');

        $dominio = self::normalizarDominio((string) ($config['dominio'] ?? 'capitalsafi.com'));
        $ruta = $config['certificado_ruta'] ?? null;

        if (filled($ruta)) {
            try {
                $certificado = $this->lector->leer(
                    File::get($ruta),
                    pathinfo($ruta, PATHINFO_EXTENSION),
                    $config['certificado_password'] ?? null,
                );
            } catch (Throwable $exception) {
                throw new ConfiguracionGraphException('No se pudo leer MSGRAPH_CERTIFICADO_RUTA: '.$exception->getMessage(), 'certificado_invalido');
            }

            return new ConexionGraph((string) $config['tenant_id'], (string) $config['client_id'], $dominio, ModoCredencialGraph::Certificado, certificado: $certificado);
        }

        $this->exigir($config['client_secret'] ?? null, 'Falta MSGRAPH_CLIENT_SECRET o MSGRAPH_CERTIFICADO_RUTA.');

        return new ConexionGraph((string) $config['tenant_id'], (string) $config['client_id'], $dominio, ModoCredencialGraph::Secreto, clientSecret: (string) $config['client_secret']);
    }

    /**
     * @throws ConfiguracionGraphException
     */
    private function exigir(mixed $valor, string $mensaje): void
    {
        if (blank($valor)) {
            throw new ConfiguracionGraphException($mensaje, 'configuracion_incompleta');
        }
    }

    private function fila(): ?GraphSetting
    {
        try {
            if (! Schema::hasTable('graph_settings')) {
                return null;
            }

            return GraphSetting::query()->first();
        } catch (Throwable) {
            return null;
        }
    }
}
