<?php

namespace CapitalSafi\Apariencia\Support\Images;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\ImageDriver as ImageDriverEnum;
use Spatie\Image\Image;

/**
 * Recodifica y guarda imágenes de marca/fondo. Nunca se sirve el archivo
 * original del usuario: se valida el contenido y se vuelve a codificar.
 */
class StudioImageProcessor
{
    /**
     * Valida sin escribir ni borrar el archivo de entrada.
     */
    public function validate(string $absolutePath, ImageProfile $profile): void
    {
        $this->assertReadableFile($absolutePath);
        $this->assertByteSize($absolutePath, $profile);
        $this->assertMimeAndMagic($absolutePath, $profile);
        $this->assertDimensions($absolutePath, $profile);
    }

    /**
     * @return string|array{favicon: string, favicon_touch: string}
     */
    public function process(string $absolutePath, ImageProfile $profile): string|array
    {
        $this->validate($absolutePath, $profile);

        // Un archivo con cabecera y dimensiones válidas aún puede estar dañado
        // por dentro: el error de decodificación se convierte en un mensaje de
        // validación en vez de un error 500.
        try {
            return $profile === ImageProfile::Favicon
                ? $this->processFavicon($absolutePath)
                : $this->encodeAndStore($absolutePath, $profile);
        } catch (InvalidImageException $exception) {
            throw $exception;
        } catch (\Throwable) {
            throw InvalidImageException::damaged();
        }
    }

    /**
     * Las dos variantes comparten el mismo ULID (`favicon-{ulid}.png` y
     * `favicon-touch-{ulid}.png`): así el icono táctil siempre se deduce del
     * favicon guardado (ver `touchIconPathFor()`).
     *
     * @return array{favicon: string, favicon_touch: string}
     */
    protected function processFavicon(string $absolutePath): array
    {
        $disk = ImageProfile::Favicon->disk();
        $directory = ImageProfile::Favicon->directory();
        $driver = $this->driver();
        $id = (string) Str::ulid();

        $favicon = $this->writeVariant($absolutePath, $driver, 32, $disk, $directory.'/favicon-'.$id.'.png');

        try {
            $touch = $this->writeVariant($absolutePath, $driver, 180, $disk, $directory.'/favicon-touch-'.$id.'.png');
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($favicon);

            throw $exception;
        }

        @unlink($absolutePath);

        return [
            'favicon' => $favicon,
            'favicon_touch' => $touch,
        ];
    }

    /**
     * Ruta del icono táctil (180×180) que acompaña a un favicon generado aquí.
     * Devuelve null para favicons con otro nombre (subidos antes de esta versión).
     */
    public static function touchIconPathFor(string $faviconPath): ?string
    {
        $name = basename($faviconPath);

        if (preg_match('/^favicon-([0-9A-HJKMNP-TV-Z]{26})\.png$/i', $name, $match) !== 1) {
            return null;
        }

        $directory = dirname($faviconPath);

        return ($directory === '.' ? '' : $directory.'/').'favicon-touch-'.$match[1].'.png';
    }

    protected function encodeAndStore(string $absolutePath, ImageProfile $profile): string
    {
        $format = $profile->outputFormat();
        $maxEdge = $profile->maxEdge();
        $driver = $this->driver();
        [$width, $height] = $this->assertDimensions($absolutePath, $profile);

        $image = Image::useImageDriver($driver)->loadFile($absolutePath);

        if ($maxEdge !== null && max($width, $height) > $maxEdge) {
            $image->fit(Fit::Max, $maxEdge, $maxEdge);
        }

        $image->format($format)->quality($format === 'png' ? $this->pngQuality($driver) : $profile->quality());

        $relative = $profile->directory().'/'.sprintf('%s-%s.%s', $profile->value, (string) Str::ulid(), $format);

        $this->saveTo($image, $profile->disk(), $relative);

        @unlink($absolutePath);

        return $relative;
    }

    protected function writeVariant(string $absolutePath, ImageDriverEnum $driver, int $size, string $disk, string $relative): string
    {
        $image = Image::useImageDriver($driver)->loadFile($absolutePath);
        $image->fit(Fit::Crop, $size, $size)->format('png')->quality($this->pngQuality($driver));

        $this->saveTo($image, $disk, $relative);

        return $relative;
    }

    /**
     * PNG no pierde calidad: siempre se usa la compresión máxima. En GD la
     * «calidad» se traduce a nivel zlib (10 → 9); en Imagick, 95 = zlib 9 con
     * filtro adaptativo.
     */
    protected function pngQuality(ImageDriverEnum $driver): int
    {
        return $driver === ImageDriverEnum::Gd ? 10 : 95;
    }

    /**
     * Escribe la imagen en un temporal y la copia al disco configurado.
     */
    protected function saveTo(Image $image, string $disk, string $relative): void
    {
        $tempOut = sys_get_temp_dir().'/'.basename($relative);

        try {
            $image->save($tempOut);
            Storage::disk($disk)->put($relative, (string) file_get_contents($tempOut), 'public');
        } finally {
            @unlink($tempOut);
        }
    }

    protected function assertReadableFile(string $absolutePath): void
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw InvalidImageException::damaged();
        }
    }

    protected function assertByteSize(string $absolutePath, ImageProfile $profile): void
    {
        $size = filesize($absolutePath);

        if ($size === false || $size <= 0) {
            throw InvalidImageException::damaged();
        }

        if ($size > $profile->maxBytes()) {
            throw InvalidImageException::tooLarge((int) ($profile->config()['max_kb'] ?? 1024));
        }
    }

    protected function assertMimeAndMagic(string $absolutePath, ImageProfile $profile): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($absolutePath) ?: '';

        if (! in_array($mime, $profile->allowedMimes(), true)) {
            throw InvalidImageException::invalidType();
        }

        $header = (string) file_get_contents($absolutePath, false, null, 0, 16);

        $ok = match (true) {
            str_starts_with($header, "\x89PNG\r\n\x1a\n") => $mime === 'image/png',
            str_starts_with($header, "\xFF\xD8\xFF") => in_array($mime, ['image/jpeg', 'image/jpg'], true),
            strlen($header) >= 12 && str_starts_with($header, 'RIFF') && substr($header, 8, 4) === 'WEBP' => $mime === 'image/webp',
            default => false,
        };

        if (! $ok) {
            throw InvalidImageException::invalidType();
        }

        return $mime;
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function assertDimensions(string $absolutePath, ImageProfile $profile): array
    {
        $info = @getimagesize($absolutePath);

        if ($info === false || ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1) {
            throw InvalidImageException::damaged();
        }

        $width = (int) $info[0];
        $height = (int) $info[1];

        if (($width * $height) > ($profile->maxMegapixels() * 1_000_000)) {
            throw InvalidImageException::megapixels();
        }

        if (
            $width < $profile->minWidth()
            || $height < $profile->minHeight()
            || $width > $profile->maxWidth()
            || $height > $profile->maxHeight()
        ) {
            throw InvalidImageException::dimensions(
                $profile->minWidth(),
                $profile->minHeight(),
                $profile->maxWidth(),
                $profile->maxHeight(),
            );
        }

        if ($profile->requiresSquare()) {
            $ratio = $width / max($height, 1);
            $tolerance = $profile->squareTolerance();

            if ($ratio < (1 - $tolerance) || $ratio > (1 + $tolerance)) {
                throw InvalidImageException::notSquare();
            }
        }

        return [$width, $height];
    }

    protected function driver(): ImageDriverEnum
    {
        $configured = config('apariencia.images.driver');

        if ($configured === 'imagick' && extension_loaded('imagick')) {
            return ImageDriverEnum::Imagick;
        }

        if ($configured === 'gd' || extension_loaded('gd')) {
            return ImageDriverEnum::Gd;
        }

        if (extension_loaded('imagick')) {
            return ImageDriverEnum::Imagick;
        }

        return ImageDriverEnum::Gd;
    }
}
