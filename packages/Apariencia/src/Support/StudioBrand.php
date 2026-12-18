<?php

namespace CapitalSafi\Apariencia\Support;

use CapitalSafi\Apariencia\Enums\LogoPlate;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use Illuminate\Support\Facades\Storage;

/**
 * API pública de marca: logos, alto, placa y favicon.
 *
 * Los ajustes se leen siempre de `StudioSettings`, que spatie registra como
 * `scoped`: cada petición y cada job de cola ven los valores guardados, también
 * si se cambiaron fuera del editor (comando de importación, otro proceso).
 */
class StudioBrand
{
    /**
     * Copias locales de logos en discos remotos (para el PDF), por ruta. Las
     * rutas llevan un ULID, así que una copia nunca queda desactualizada.
     *
     * @var array<string, string>
     */
    protected static array $remoteCopies = [];

    public static function flush(): void
    {
        static::$remoteCopies = [];
    }

    public static function logoUrl(bool $dark = false): ?string
    {
        $path = static::logoPathRelative($dark);

        return $path ? static::publicUrl('logo_light', $path) : null;
    }

    /**
     * Ruta local usable p. ej. en PDF. Con disco remoto descarga una copia temporal.
     */
    public static function logoPath(bool $dark = false): ?string
    {
        $relative = static::logoPathRelative($dark);

        if ($relative === null) {
            return null;
        }

        $disk = StudioAssets::disk('logo_light');
        $storage = Storage::disk($disk);

        if (method_exists($storage, 'path')) {
            $local = rescue(fn () => $storage->path($relative), null, false);

            if (is_string($local) && is_file($local)) {
                return $local;
            }
        }

        if (isset(static::$remoteCopies[$relative]) && is_file(static::$remoteCopies[$relative])) {
            return static::$remoteCopies[$relative];
        }

        $contents = rescue(fn () => $storage->get($relative), null, false);

        if (! is_string($contents) || $contents === '') {
            return null;
        }

        $temp = sys_get_temp_dir().'/apariencia-logo-'.md5($relative).'.'.pathinfo($relative, PATHINFO_EXTENSION);
        file_put_contents($temp, $contents);
        static::$remoteCopies[$relative] = $temp;

        return $temp;
    }

    public static function logoHeight(): ?string
    {
        $height = static::settings()['logo_height'] ?? config('apariencia.defaults.logo_height', '2.5rem');

        return is_string($height) && $height !== '' ? $height : null;
    }

    public static function faviconUrl(): ?string
    {
        $path = static::settings()['favicon'] ?? null;

        return is_string($path) && $path !== '' ? static::publicUrl('favicon', $path) : null;
    }

    public static function touchIconUrl(): ?string
    {
        $path = static::settings()['favicon_touch'] ?? null;

        return is_string($path) && $path !== '' ? static::publicUrl('favicon_touch', $path) : null;
    }

    /**
     * ¿Mostrar la placa clara detrás del logo en modo oscuro?
     */
    public static function logoPlateActive(): bool
    {
        $plate = LogoPlate::tryFrom((string) (static::settings()['logo_plate'] ?? 'auto')) ?? LogoPlate::Auto;

        return match ($plate) {
            LogoPlate::Always => true,
            LogoPlate::Never => false,
            LogoPlate::Auto => blank(static::settings()['logo_dark'] ?? null),
        };
    }

    public static function logoPlate(): LogoPlate
    {
        return LogoPlate::tryFrom((string) (static::settings()['logo_plate'] ?? 'auto')) ?? LogoPlate::Auto;
    }

    protected static function logoPathRelative(bool $dark): ?string
    {
        $settings = static::settings();
        $preferred = $dark ? ($settings['logo_dark'] ?? null) : ($settings['logo_light'] ?? null);
        $fallback = $settings['logo_light'] ?? null;
        $path = is_string($preferred) && $preferred !== '' ? $preferred : $fallback;

        return is_string($path) && $path !== '' ? StudioAssets::cleanPath('logo_light', $path) : null;
    }

    protected static function publicUrl(string $key, string $path): ?string
    {
        $path = StudioAssets::cleanPath($key, $path);

        if ($path === null) {
            return null;
        }

        return rescue(fn () => Storage::disk(StudioAssets::disk($key))->url($path), null, false);
    }

    /**
     * @return array<string, mixed>
     */
    protected static function settings(): array
    {
        $settings = rescue(fn () => app(StudioSettings::class)->toArray(), [], false);

        return is_array($settings) ? $settings : [];
    }
}
