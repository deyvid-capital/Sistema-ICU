<?php

namespace SistemaIcu\Documentacion\Pdf;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use SistemaIcu\Documentacion\Contenido\Capitulo;
use SistemaIcu\Documentacion\Contenido\Guia;
use SistemaIcu\Documentacion\Contenido\Pagina;
use SistemaIcu\Documentacion\Contracts\Anfitrion;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * La guía en PDF, con solo lo que cada usuario puede ver.
 *
 * El archivo se identifica por una clave calculada con el contenido visible
 * para el usuario (textos y capturas). Dos personas que ven lo
 * mismo comparten archivo, y cualquier cambio de contenido o de permisos da
 * una clave nueva. La clave nunca llega por la URL: siempre se recalcula con
 * el usuario en sesión, así que nadie puede pedir el PDF de otro perfil.
 */
class GuiaPdf
{
    /**
     * Subir este número invalida todos los PDF ya generados (cambio de plantilla).
     */
    private const VERSION_DE_PLANTILLA = 2;

    private const CARPETA = 'guia/pdf';

    /**
     * Segundos durante los que no se vuelve a encolar el mismo PDF para el mismo usuario.
     */
    private const ESPERA_ENTRE_PEDIDOS = 300;

    public function __construct(
        private Guia $guia,
        private Anfitrion $anfitrion,
        private GeneradorPdf $pdf,
    ) {}

    /**
     * Lo que entra en el PDF: los capítulos visibles con sus páginas visibles.
     * Con `$capitulo`, solo ese; null si el usuario no puede verlo.
     *
     * @return list<array{capitulo: Capitulo, paginas: list<Pagina>}>|null
     */
    public function contenido(User $usuario, ?string $capitulo = null): ?array
    {
        if ($capitulo !== null) {
            $unico = $this->guia->capituloVisible($usuario, $capitulo);

            return $unico === null ? null : [$this->parte($usuario, $unico)];
        }

        $partes = $this->guia->visiblesPara($usuario)
            ->map(fn (Capitulo $visible): array => $this->parte($usuario, $visible))
            ->values()
            ->all();

        return $partes === [] ? null : $partes;
    }

    /**
     * El PDF ya generado para lo que este usuario puede ver, si existe.
     */
    public function listo(User $usuario, ?string $capitulo = null): bool
    {
        $ruta = $this->ruta($usuario, $capitulo);

        return $ruta !== null && $this->disco()->exists($ruta);
    }

    /**
     * Encola la generación, salvo que este usuario ya la haya pedido hace poco.
     */
    public function pedir(User $usuario, ?string $capitulo = null): void
    {
        $ruta = $this->ruta($usuario, $capitulo);

        if ($ruta !== null && Cache::add('guia-pdf:'.$usuario->getKey().':'.sha1($ruta), true, self::ESPERA_ENTRE_PEDIDOS)) {
            GenerarGuiaPdfJob::dispatch((string) $usuario->getKey(), $capitulo);
        }
    }

    /**
     * Genera y guarda el PDF si todavía no existe. Devuelve false si el usuario
     * no tiene nada que ver.
     */
    public function generar(User $usuario, ?string $capitulo = null): bool
    {
        $partes = $this->contenido($usuario, $capitulo);

        if ($partes === null) {
            return false;
        }

        $ruta = $this->rutaDe($partes, $capitulo);

        if (! $this->disco()->exists($ruta)) {
            $this->disco()->put($ruta, $this->pdf->desdeVista('documentacion-icu::pdf.guia', [
                'partes' => $partes,
                'soloUnCapitulo' => $capitulo !== null,
                'generado' => now(),
                'logo' => $this->logoIncrustado(),
            ]));
        }

        return true;
    }

    public function descargar(User $usuario, ?string $capitulo = null): StreamedResponse
    {
        return $this->disco()->download(
            (string) $this->ruta($usuario, $capitulo),
            $capitulo === null ? 'Guia-de-usuario.pdf' : "Guia-de-usuario-{$capitulo}.pdf",
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * Borra los PDF generados hace más de `$dias` días. Los que sigan
     * vigentes se vuelven a generar la próxima vez que alguien los pida.
     */
    public function limpiar(int $dias): int
    {
        $limite = now()->subDays($dias)->getTimestamp();

        $viejos = array_values(array_filter(
            $this->disco()->files(self::CARPETA),
            fn (string $archivo): bool => $this->disco()->lastModified($archivo) < $limite,
        ));

        $this->disco()->delete($viejos);

        return count($viejos);
    }

    private function ruta(User $usuario, ?string $capitulo): ?string
    {
        $partes = $this->contenido($usuario, $capitulo);

        return $partes === null ? null : $this->rutaDe($partes, $capitulo);
    }

    /**
     * @param  list<array{capitulo: Capitulo, paginas: list<Pagina>}>  $partes
     */
    private function rutaDe(array $partes, ?string $capitulo): string
    {
        $huella = [
            'plantilla' => self::VERSION_DE_PLANTILLA,
            'alcance' => $capitulo ?? '*',
            'partes' => array_map(fn (array $parte): array => [
                $parte['capitulo']->slug,
                $parte['capitulo']->titulo,
                $parte['capitulo']->grupo,
                $parte['capitulo']->resumen,
                array_map(fn (Pagina $pagina): array => [
                    $pagina->slug,
                    $pagina->titulo,
                    $pagina->resumen,
                    $markdown = $pagina->markdown(),
                    array_map(
                        fn (string $imagen): ?int => $this->guia->versionDeImagen($pagina->capitulo, $imagen),
                        Pagina::imagenesEn($markdown),
                    ),
                ], $parte['paginas']),
            ], $partes),
        ];

        return self::CARPETA.'/'.hash('sha256', (string) json_encode($huella)).'.pdf';
    }

    /**
     * @return array{capitulo: Capitulo, paginas: list<Pagina>}
     */
    private function parte(User $usuario, Capitulo $capitulo): array
    {
        return ['capitulo' => $capitulo, 'paginas' => $capitulo->paginasVisiblesPara($usuario)];
    }

    /**
     * El logo del sistema como data URI: Chrome genera el PDF sin acceso a sus archivos.
     */
    private function logoIncrustado(): ?string
    {
        $ruta = $this->anfitrion->logoParaPdf();

        if ($ruta === null || ! is_file($ruta)) {
            return null;
        }

        return 'data:'.(mime_content_type($ruta) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($ruta));
    }

    private function disco(): Filesystem
    {
        return Storage::disk($this->anfitrion->disco());
    }
}
