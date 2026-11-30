<?php

namespace App\Services\MicrosoftGraph;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use SensitiveParameter;

/**
 * Guarda el certificado de la aplicación en el disco privado, cifrado con
 * APP_KEY. Nunca queda en `public` ni en Git.
 */
class AlmacenCertificadoGraph
{
    private const DISCO = 'local';

    private const DIRECTORIO = 'microsoft-graph';

    public function guardar(#[SensitiveParameter] string $contenido, string $extension): string
    {
        $ruta = self::DIRECTORIO.'/certificado-'.Str::uuid().'.'.strtolower($extension).'.enc';

        Storage::disk(self::DISCO)->put($ruta, Crypt::encryptString($contenido));

        return $ruta;
    }

    public function leer(string $ruta): string
    {
        $contenido = Storage::disk(self::DISCO)->get($ruta);

        if ($contenido === null) {
            throw new RuntimeException('No se encontró el certificado de Microsoft 365 guardado.');
        }

        return Crypt::decryptString($contenido);
    }

    /**
     * Extensión original (`pem`, `pfx`) a partir de la ruta interna.
     */
    public function extension(string $ruta): string
    {
        return pathinfo(Str::beforeLast($ruta, '.enc'), PATHINFO_EXTENSION);
    }

    public function eliminar(?string $ruta): void
    {
        if (filled($ruta)) {
            Storage::disk(self::DISCO)->delete($ruta);
        }
    }
}
