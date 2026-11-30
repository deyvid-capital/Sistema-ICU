<?php

namespace Tests\Feature\MicrosoftGraph;

use App\Enums\ModoCredencialGraph;
use App\Exceptions\MicrosoftGraph\CertificadoGraphInvalidoException;
use App\Services\MicrosoftGraph\ConexionGraph;
use App\Services\MicrosoftGraph\GraphTokenProvider;
use App\Services\MicrosoftGraph\LectorCertificadoGraph;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CertificadoGraphTest extends TestCase
{
    use GeneraCertificados;

    public function test_lee_un_pfx_con_contrasena_y_calcula_la_huella(): void
    {
        ['pfx' => $pfx, 'huella' => $huella] = $this->certificadoDePrueba('Clave#1');

        $certificado = app(LectorCertificadoGraph::class)->leer($pfx, 'pfx', 'Clave#1');

        $this->assertSame($huella, $certificado->huella);
        $this->assertTrue($certificado->vigente());
        $this->assertSame('ICU Pruebas', $certificado->sujeto);
    }

    public function test_lee_un_pem_con_su_clave(): void
    {
        ['pem' => $pem, 'huella' => $huella] = $this->certificadoDePrueba();

        $this->assertSame($huella, app(LectorCertificadoGraph::class)->leer($pem, 'pem')->huella);
    }

    public function test_rechaza_una_contrasena_incorrecta(): void
    {
        ['pfx' => $pfx] = $this->certificadoDePrueba('Clave#1');

        $this->expectException(CertificadoGraphInvalidoException::class);

        app(LectorCertificadoGraph::class)->leer($pfx, 'pfx', 'otra');
    }

    public function test_rechaza_un_pem_sin_clave_privada(): void
    {
        ['certificado' => $soloCertificado] = $this->certificadoDePrueba();

        $this->expectException(CertificadoGraphInvalidoException::class);
        $this->expectExceptionMessage('clave privada');

        app(LectorCertificadoGraph::class)->leer($soloCertificado, 'pem');
    }

    public function test_rechaza_una_clave_que_no_corresponde_al_certificado(): void
    {
        ['certificado' => $certificado] = $this->certificadoDePrueba();
        ['clave' => $otraClave] = $this->certificadoDePrueba();

        $this->expectException(CertificadoGraphInvalidoException::class);
        $this->expectExceptionMessage('no corresponde');

        app(LectorCertificadoGraph::class)->leer($certificado.$otraClave, 'pem');
    }

    public function test_rechaza_otras_extensiones(): void
    {
        $this->expectException(CertificadoGraphInvalidoException::class);

        app(LectorCertificadoGraph::class)->leer('contenido', 'txt');
    }

    public function test_el_token_con_certificado_envia_una_asercion_firmada_y_no_un_secreto(): void
    {
        ['pem' => $pem, 'certificado' => $certificadoPem] = $this->certificadoDePrueba();
        $certificado = app(LectorCertificadoGraph::class)->leer($pem, 'pem');

        Http::fake(['login.microsoftonline.com/*' => Http::response(['access_token' => 'token', 'expires_in' => 3599])]);

        $conexion = new ConexionGraph('11111111-2222-3333-4444-555555555555', '99999999-8888-7777-6666-555555555555', 'capitalsafi.com', ModoCredencialGraph::Certificado, certificado: $certificado);

        $this->assertSame('token', app(GraphTokenProvider::class)->token($conexion));

        Http::assertSent(function (Request $request) use ($certificado, $certificadoPem): bool {
            $this->assertSame('https://login.microsoftonline.com/11111111-2222-3333-4444-555555555555/oauth2/v2.0/token', $request->url());
            $this->assertArrayNotHasKey('client_secret', $request->data());
            $this->assertSame('client_credentials', $request['grant_type']);

            [$cabecera, $carga, $firma] = explode('.', $request['client_assertion']);
            $decodificar = fn (string $parte): string => base64_decode(strtr($parte, '-_', '+/'));

            $this->assertSame($certificado->x5t(), json_decode($decodificar($cabecera), true)['x5t']);
            $this->assertSame('99999999-8888-7777-6666-555555555555', json_decode($decodificar($carga), true)['iss']);
            $this->assertSame(1, openssl_verify("{$cabecera}.{$carga}", $decodificar($firma), openssl_pkey_get_public($certificadoPem), OPENSSL_ALGO_SHA256));

            return true;
        });
    }
}
