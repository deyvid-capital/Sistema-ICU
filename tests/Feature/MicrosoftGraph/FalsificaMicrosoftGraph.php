<?php

namespace Tests\Feature\MicrosoftGraph;

use App\Enums\ModoCredencialGraph;
use App\Models\GraphSetting;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Respuestas grabadas de Entra ID y Microsoft Graph, sin token real.
 */
trait FalsificaMicrosoftGraph
{
    /**
     * @var array<string, mixed>
     */
    private array $respuestasGraph = [];

    private bool $graphFalsificado = false;

    protected const SKU_E3 = '6fd2c87f-b296-42f0-b197-1e91e994b900';

    protected const SKU_EXCHANGE = '4b9405b0-7788-4568-add1-99614e613b69';

    protected const SKU_NUEVO = 'aaaaaaaa-1111-2222-3333-bbbbbbbbbbbb';

    protected function configurarConexion(array $atributos = []): GraphSetting
    {
        return GraphSetting::query()->create(array_merge([
            'activo' => true,
            'tenant_id' => '11111111-2222-3333-4444-555555555555',
            'client_id' => '99999999-8888-7777-6666-555555555555',
            'dominio' => 'capitalsafi.com',
            'modo_credencial' => ModoCredencialGraph::Secreto,
            'client_secret' => 'Secreto-De-Prueba~123',
        ], $atributos));
    }

    /**
     * @param  list<array<string, mixed>>  $skus
     * @return array<string, mixed>
     */
    protected function sku(string $skuId, string $partNumber, int $total = 10, int $consumidas = 3, string $estado = 'Enabled'): array
    {
        return [
            'skuId' => $skuId,
            'skuPartNumber' => $partNumber,
            'capabilityStatus' => $estado,
            'appliesTo' => 'User',
            'consumedUnits' => $consumidas,
            'prepaidUnits' => ['enabled' => $total, 'suspended' => 0, 'warning' => 0, 'lockedOut' => 0],
            'servicePlans' => [
                ['servicePlanId' => 'efb87545-963c-4e0d-99df-69c6916d9eb0', 'servicePlanName' => 'EXCHANGE_S_ENTERPRISE', 'provisioningStatus' => 'Success', 'appliesTo' => 'User'],
            ],
        ];
    }

    /**
     * @param  list<string>  $skus
     * @return array<string, mixed>
     */
    protected function cuenta(string $correo, array $skus = [], ?string $id = null, string $tipo = 'Member', ?string $upn = null): array
    {
        return [
            'id' => $id ?? (string) str()->uuid(),
            'displayName' => 'Cuenta '.$correo,
            'mail' => $correo,
            'userPrincipalName' => $upn ?? $correo,
            'userType' => $tipo,
            'accountEnabled' => true,
            'assignedLicenses' => array_map(fn (string $sku): array => ['skuId' => $sku, 'disabledPlans' => []], $skus),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $skus
     * @param  list<list<array<string, mixed>>|PromiseInterface>  $paginasUsuarios  Cada elemento es una página o una respuesta ya armada.
     */
    protected function falsificarGraph(array $skus, array $paginasUsuarios = [[]], ?PromiseInterface $respuestaCatalogo = null): void
    {
        $secuencia = Http::sequence();
        $total = count($paginasUsuarios);

        foreach (array_values($paginasUsuarios) as $indice => $pagina) {
            if ($pagina instanceof PromiseInterface) {
                $secuencia->pushResponse($pagina);

                continue;
            }

            $cuerpo = ['value' => $pagina];

            if ($indice < $total - 1) {
                $cuerpo['@odata.nextLink'] = 'https://graph.microsoft.com/v1.0/users?$skiptoken=pagina'.($indice + 2);
            }

            $secuencia->push($cuerpo);
        }

        $this->respuestasGraph = [
            'catalogo' => $respuestaCatalogo ?? Http::response(['value' => $skus]),
            'usuarios' => $secuencia,
        ];

        // Http::fake() acumula stubs y gana el primero: se registra una sola vez
        // y cada llamada a este método reemplaza las respuestas.
        if ($this->graphFalsificado) {
            return;
        }

        $this->graphFalsificado = true;

        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => $this->tokenFalso(), 'expires_in' => 3599, 'token_type' => 'Bearer']),
            'graph.microsoft.com/v1.0/subscribedSkus*' => fn () => $this->respuestasGraph['catalogo'],
            'graph.microsoft.com/v1.0/users*' => fn (Request $request) => ($this->respuestasGraph['usuarios'])($request),
        ]);
    }

    /**
     * @param  list<string>  $roles
     */
    protected function tokenFalso(array $roles = ['LicenseAssignment.Read.All', 'User.Read.All']): string
    {
        $parte = fn (array $datos): string => rtrim(strtr(base64_encode((string) json_encode($datos)), '+/', '-_'), '=');

        return $parte(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$parte(['roles' => $roles]).'.firma';
    }

    protected function assertSinEscriturasAGraph(): void
    {
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'graph.microsoft.com')
            && $request->method() !== 'GET');
    }
}
