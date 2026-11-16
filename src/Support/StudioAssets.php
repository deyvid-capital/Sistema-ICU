<?php

namespace CapitalSafi\Apariencia\Support;

use CapitalSafi\Apariencia\Models\StudioProfile;
use CapitalSafi\Apariencia\Models\StudioUserPreference;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Archivos subidos desde el editor (marca y fondos).
 *
 * Al reemplazar o quitar una imagen —incluido "Restablecer" + guardar— el
 * archivo anterior se borra del disco, salvo que lo siga usando otro ajuste,
 * un perfil guardado o la apariencia personal de algún usuario.
 */
class StudioAssets
{
    public const KEYS = [
        'favicon',
        'favicon_touch',
        'logo_light',
        'logo_dark',
        'backdrop_image',
        'dark_backdrop_image',
    ];

    public const BRAND_KEYS = ['favicon', 'favicon_touch', 'logo_light', 'logo_dark'];

    public static function disk(string $key): string
    {
        return in_array($key, static::BRAND_KEYS, true)
            ? config('apariencia.brand_disk')
            : config('apariencia.backdrop_disk');
    }

    public static function directory(string $key): string
    {
        return trim(
            in_array($key, static::BRAND_KEYS, true)
                ? config('apariencia.brand_directory')
                : config('apariencia.backdrop_directory'),
            '/',
        );
    }

    public static function storage(string $key): Filesystem
    {
        return Storage::disk(static::disk($key));
    }

    /**
     * Solo se aceptan rutas dentro de la carpeta configurada para esa clave:
     * un valor manipulado nunca puede apuntar (ni borrar) otro archivo.
     */
    public static function cleanPath(string $key, mixed $value): ?string
    {
        if (is_array($value)) {
            $value = collect($value)->first();
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = ltrim(str_replace('\\', '/', $value), '/');

        return static::isInsideDirectory($key, $value) ? $value : null;
    }

    public static function isInsideDirectory(string $key, string $path): bool
    {
        return ! str_contains($path, '..') && str_starts_with($path, static::directory($key).'/');
    }

    /**
     * Borra los archivos indicados que ya no estén referenciados en ningún lado.
     *
     * @param  array<string, string|null>  $candidates  clave => ruta
     * @return array<int, string> rutas borradas
     */
    public static function deleteUnused(array $candidates): array
    {
        $candidates = collect($candidates)
            ->map(fn (mixed $path, string $key) => in_array($key, static::KEYS, true) ? static::cleanPath($key, $path) : null)
            ->filter();

        if ($candidates->isEmpty()) {
            return [];
        }

        $inUse = static::referencedPaths();
        $deleted = [];

        foreach ($candidates as $key => $path) {
            if ($inUse->contains($path)) {
                continue;
            }

            if (rescue(fn () => static::storage($key)->exists($path) && static::storage($key)->delete($path), false, false)) {
                $deleted[] = $path;
            }
        }

        return $deleted;
    }

    /**
     * Archivos de las carpetas del paquete que nadie referencia (por ejemplo,
     * una subida que se abandonó sin guardar). Lo usa apariencia:limpiar.
     *
     * @return array<int, string> rutas borradas
     */
    public static function purgeOrphans(bool $dryRun = false): array
    {
        $inUse = static::referencedPaths();
        $orphans = [];
        $seenDisks = [];

        foreach (static::KEYS as $key) {
            $diskDir = static::disk($key).'|'.static::directory($key);

            if (isset($seenDisks[$diskDir])) {
                continue;
            }

            $seenDisks[$diskDir] = true;
            $files = rescue(fn () => static::storage($key)->allFiles(static::directory($key)), [], false);

            foreach ($files as $path) {
                if ($inUse->contains($path)) {
                    continue;
                }

                if ($dryRun || static::storage($key)->delete($path)) {
                    $orphans[] = $path;
                }
            }
        }

        return $orphans;
    }

    /**
     * Todas las rutas de imagen en uso: ajustes globales, perfiles y
     * apariencias personales.
     *
     * @return Collection<int, string>
     */
    public static function referencedPaths(): Collection
    {
        $settings = rescue(fn () => app(StudioSettings::class)->refresh(), null, false);

        $sources = collect([$settings ? collect(static::KEYS)->mapWithKeys(fn (string $key) => [$key => $settings->{$key} ?? null])->all() : []])
            ->merge(rescue(fn () => StudioProfile::query()->pluck('data')->all(), [], false))
            ->merge(rescue(fn () => StudioUserPreference::query()->pluck('data')->all(), [], false));

        return $sources
            ->flatMap(function (mixed $data): array {
                $data = is_array($data) ? $data : (json_decode((string) $data, true) ?: []);

                return array_values(array_filter(array_map(
                    fn (string $key) => is_string($data[$key] ?? null) ? $data[$key] : null,
                    static::KEYS,
                )));
            })
            ->unique()
            ->values();
    }
}
