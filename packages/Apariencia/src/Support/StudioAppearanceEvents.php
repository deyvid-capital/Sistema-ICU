<?php

namespace CapitalSafi\Apariencia\Support;

use CapitalSafi\Apariencia\Events\AparienciaActualizada;
use Illuminate\Support\Arr;

class StudioAppearanceEvents
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  array<int, string>  $deletedPaths
     * @param  'global'|'personal'  $alcance
     * @param  'guardado'|'restablecido'  $accion
     */
    public static function dispatch(
        array $before,
        array $after,
        array $deletedPaths,
        string $alcance,
        string $accion,
    ): void {
        $subidos = [];
        $eliminados = [];

        foreach (StudioAssets::KEYS as $key) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;

            if (is_string($new) && $new !== '' && $new !== $old) {
                $subidos[$key] = $new;
            }

            if (is_string($old) && $old !== '' && $old !== $new) {
                $eliminados[$key] = $old;
            }
        }

        AparienciaActualizada::dispatch(
            $alcance,
            Arr::except($before, StudioAssets::KEYS),
            Arr::except($after, StudioAssets::KEYS),
            ['subidos' => $subidos, 'eliminados' => $eliminados],
            $accion,
        );

        StudioBrand::flush();
    }
}
