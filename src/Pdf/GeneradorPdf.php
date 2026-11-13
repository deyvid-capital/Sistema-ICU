<?php

namespace SistemaIcu\Documentacion\Pdf;

use Spatie\Browsershot\Browsershot;

/**
 * Convierte una vista en PDF con Chrome sin interfaz (Browsershot).
 */
class GeneradorPdf
{
    /**
     * @param  view-string  $vista
     * @param  array<string, mixed>  $datos
     */
    public function desdeVista(string $vista, array $datos = []): string
    {
        $pdf = Browsershot::html(view($vista, $datos)->render())
            ->setNodeModulePath(base_path('node_modules'))
            ->noSandbox()
            ->showBackground()
            ->format('Letter')
            ->margins(20, 15, 20, 20)
            ->timeout(120);

        $chrome = $this->rutaDeChrome();

        if ($chrome !== null) {
            $pdf->setChromePath($chrome);
        }

        return $pdf->pdf();
    }

    /**
     * El Chrome configurado o, si no hay, el que instala Puppeteer.
     */
    public function rutaDeChrome(): ?string
    {
        $configurado = config('documentacion-icu.pdf.chrome') ?? config('services.browsershot.chrome_path');

        if (is_string($configurado) && $configurado !== '' && is_file($configurado)) {
            return $configurado;
        }

        $home = getenv('HOME') ?: (string) ($_SERVER['HOME'] ?? '');

        foreach ([
            $home.'/.cache/puppeteer/chrome-headless-shell/*/chrome-headless-shell-linux64/chrome-headless-shell',
            $home.'/.cache/puppeteer/chrome/*/chrome-linux64/chrome',
        ] as $patron) {
            $encontrados = glob($patron) ?: [];

            if ($encontrados !== []) {
                rsort($encontrados);

                return $encontrados[0];
            }
        }

        return null;
    }
}
