<?php

namespace SistemaIcu\Documentacion\Tests;

use App\Models\User;
use App\Notifications\CriticalEventNotification;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery\MockInterface;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contracts\Anfitrion;
use SistemaIcu\Documentacion\Filament\Pages\Inicio;
use SistemaIcu\Documentacion\Filament\Pages\VerPagina;
use SistemaIcu\Documentacion\Pdf\GeneradorPdf;
use SistemaIcu\Documentacion\Pdf\GenerarGuiaPdfJob;
use SistemaIcu\Documentacion\Pdf\GuiaPdf;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GuiaPdfTest extends TestCase
{
    use RefreshDatabase;

    private const PERMISO_GUIA = 'View:GuiaUsuario';

    /**
     * HTML con el que se pidió generar cada PDF, en orden.
     *
     * @var list<string>
     */
    protected array $htmlGenerado = [];

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Storage::fake('local');
        Queue::fake();
        Notification::fake();

        $this->app->instance(Guia::class, new Guia(__DIR__.'/Fixtures/docs'));
        $this->app->forgetInstance(GuiaPdf::class);
        Filament::setCurrentPanel(Filament::getPanel('guia'));

        $this->mock(GeneradorPdf::class, function (MockInterface $mock): void {
            $mock->shouldReceive('desdeVista')->andReturnUsing(function (string $vista, array $datos): string {
                $this->htmlGenerado[] = view($vista, $datos)->render();

                return '%PDF-falso';
            });
        });
    }

    public function test_el_pdf_trae_solo_lo_que_el_usuario_puede_ver(): void
    {
        $pdf = app(GuiaPdf::class);

        $this->assertTrue($pdf->generar($this->usuarioCon(), null));
        $this->assertStringContainsString('Capítulo general', $this->htmlGenerado[0]);
        $this->assertStringNotContainsString('Capítulo de equipos', $this->htmlGenerado[0]);

        $this->assertTrue($pdf->generar($this->usuarioCon('ViewAny:Equipo'), null));
        $this->assertStringContainsString('Capítulo de equipos', $this->htmlGenerado[1]);
        $this->assertStringContainsString('Ver equipos', $this->htmlGenerado[1]);
        $this->assertStringNotContainsString('Registrar equipo', $this->htmlGenerado[1]);

        $this->assertTrue($pdf->generar($this->usuarioCon('ViewAny:Equipo', 'Create:Equipo'), null));
        $this->assertStringContainsString('Registrar equipo', $this->htmlGenerado[2]);
    }

    public function test_las_capturas_van_incrustadas_y_no_enlazadas(): void
    {
        app(GuiaPdf::class)->generar($this->usuarioCon('ViewAny:Equipo'), 'equipos');

        $this->assertStringContainsString('src="data:image/webp;base64,', $this->htmlGenerado[0]);
        $this->assertStringNotContainsString('/guia/img/', $this->htmlGenerado[0]);
    }

    public function test_no_se_genera_el_pdf_de_un_capitulo_sin_permiso(): void
    {
        $usuario = $this->usuarioCon();
        $pdf = app(GuiaPdf::class);

        $this->assertNull($pdf->contenido($usuario, 'equipos'));
        $this->assertFalse($pdf->generar($usuario, 'equipos'));
        $this->assertSame([], $this->htmlGenerado);

        $this->actingAs($usuario)->get(route('filament.guia.pdf', ['capitulo' => 'equipos']))->assertNotFound();
        Queue::assertNothingPushed();
    }

    public function test_usuarios_con_el_mismo_contenido_visible_comparten_el_archivo(): void
    {
        $pdf = app(GuiaPdf::class);

        $pdf->generar($this->usuarioCon('ViewAny:Equipo'), null);
        $this->assertTrue($pdf->listo($this->usuarioCon('ViewAny:Equipo'), null));
        $this->assertFalse($pdf->listo($this->usuarioCon('ViewAny:Equipo', 'Create:Equipo'), null));
        $this->assertFalse($pdf->listo($this->usuarioCon(), null));

        $pdf->generar($this->usuarioCon('ViewAny:Equipo'), null);
        $this->assertCount(1, $this->htmlGenerado);
        $this->assertCount(1, Storage::disk('local')->files('guia/pdf'));
    }

    public function test_el_pdf_de_un_capitulo_y_el_de_toda_la_guia_son_archivos_distintos(): void
    {
        $usuario = $this->usuarioCon('ViewAny:Equipo');
        $pdf = app(GuiaPdf::class);

        $pdf->generar($usuario, 'equipos');

        $this->assertTrue($pdf->listo($usuario, 'equipos'));
        $this->assertFalse($pdf->listo($usuario, null));
        $this->assertStringNotContainsString('Capítulo general', $this->htmlGenerado[0]);
    }

    public function test_cambiar_un_texto_o_una_captura_deja_obsoleto_el_pdf(): void
    {
        $copia = storage_path('framework/testing/guia-docs-'.uniqid());
        File::copyDirectory(__DIR__.'/Fixtures/docs', $copia);
        $this->app->instance(Guia::class, new Guia($copia));
        $this->app->forgetInstance(GuiaPdf::class);

        try {
            $usuario = $this->usuarioCon('ViewAny:Equipo');
            $pdf = app(GuiaPdf::class);

            $pdf->generar($usuario, 'equipos');
            $this->assertTrue($pdf->listo($usuario, 'equipos'));

            File::append("{$copia}/02-equipos/01-ver.md", "\n\nTexto nuevo.\n");
            $this->assertFalse($pdf->listo($usuario, 'equipos'));

            $pdf->generar($usuario, 'equipos');
            $this->assertTrue($pdf->listo($usuario, 'equipos'));
            $this->assertStringContainsString('Texto nuevo.', $this->htmlGenerado[1]);

            touch("{$copia}/02-equipos/img/ver-01.webp", time() + 60);
            clearstatcache();
            $this->assertFalse($pdf->listo($usuario, 'equipos'));
        } finally {
            File::deleteDirectory($copia);
        }
    }

    public function test_el_boton_encola_la_generacion_cuando_el_pdf_no_existe(): void
    {
        $usuario = $this->usuarioCon('ViewAny:Equipo');
        $this->actingAs($usuario);

        Livewire::test(VerPagina::class, ['capitulo' => 'equipos', 'pagina' => 'ver'])
            ->assertActionVisible('descargarPdfCapitulo')
            ->assertActionVisible('descargarPdfGuia')
            ->callAction('descargarPdfCapitulo')
            ->assertNotified('Estamos preparando tu PDF')
            ->callAction('descargarPdfCapitulo');

        Queue::assertPushed(GenerarGuiaPdfJob::class, 1);
        Queue::assertPushed(
            GenerarGuiaPdfJob::class,
            fn (GenerarGuiaPdfJob $job): bool => $job->usuarioId === $usuario->id && $job->capitulo === 'equipos',
        );
    }

    public function test_el_boton_descarga_al_instante_cuando_el_pdf_ya_existe(): void
    {
        $usuario = $this->usuarioCon('ViewAny:Equipo');
        $this->actingAs($usuario);
        app(GuiaPdf::class)->generar($usuario, null);

        Livewire::test(Inicio::class)
            ->callAction('descargarPdfGuia')
            ->assertFileDownloaded('Guia-de-usuario.pdf', '%PDF-falso');

        Queue::assertNothingPushed();
    }

    public function test_el_job_genera_el_pdf_y_avisa_al_usuario_con_el_enlace(): void
    {
        $usuario = $this->usuarioCon('ViewAny:Equipo');

        (new GenerarGuiaPdfJob($usuario->id, 'equipos'))->handle(app(GuiaPdf::class), app(Anfitrion::class));

        $this->assertTrue(app(GuiaPdf::class)->listo($usuario, 'equipos'));
        Notification::assertSentTo(
            $usuario,
            CriticalEventNotification::class,
            fn (CriticalEventNotification $aviso): bool => $aviso->url === route('filament.guia.pdf', ['capitulo' => 'equipos']),
        );

        $this->actingAs($usuario)
            ->get(route('filament.guia.pdf', ['capitulo' => 'equipos']))
            ->assertOk()
            ->assertDownload('Guia-de-usuario-equipos.pdf');
    }

    public function test_el_job_no_avisa_si_el_usuario_perdio_el_acceso(): void
    {
        $usuario = $this->usuarioCon();

        (new GenerarGuiaPdfJob($usuario->id, 'equipos'))->handle(app(GuiaPdf::class), app(Anfitrion::class));

        Notification::assertNothingSent();
        $this->assertSame([], Storage::disk('local')->files('guia/pdf'));
    }

    public function test_el_enlace_prepara_un_pdf_nuevo_si_el_anterior_quedo_obsoleto(): void
    {
        $usuario = $this->usuarioCon('ViewAny:Equipo');

        $this->actingAs($usuario)
            ->get(route('filament.guia.pdf'))
            ->assertRedirect(Inicio::getUrl(panel: 'guia'));

        Queue::assertPushed(GenerarGuiaPdfJob::class, fn (GenerarGuiaPdfJob $job): bool => $job->capitulo === null);
    }

    public function test_la_descarga_exige_sesion(): void
    {
        $this->get(route('filament.guia.pdf'))->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_la_limpieza_borra_solo_los_pdf_viejos(): void
    {
        $pdf = app(GuiaPdf::class);
        $pdf->generar($this->usuarioCon(), null);

        $disco = Storage::disk('local');
        touch($disco->path($disco->files('guia/pdf')[0]), now()->subDays(40)->getTimestamp());

        $pdf->generar($this->usuarioCon('ViewAny:Equipo'), null);

        $this->artisan('guia:limpiar-pdf')->assertSuccessful();

        $this->assertCount(1, Storage::disk('local')->files('guia/pdf'));
        $this->assertTrue($pdf->listo($this->usuarioCon('ViewAny:Equipo'), null));
        $this->assertFalse($pdf->listo($this->usuarioCon(), null));
    }

    private function usuarioCon(string ...$permisos): User
    {
        $usuario = User::factory()->create();
        $rol = Role::create(['name' => 'rol-'.fake()->unique()->uuid(), 'guard_name' => 'web']);

        // Abrir la guía exige su permiso (lo define el sistema anfitrión).
        foreach ([...$permisos, self::PERMISO_GUIA] as $permiso) {
            $rol->givePermissionTo(Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']));
        }

        $usuario->assignRole($rol);

        return $usuario;
    }
}
