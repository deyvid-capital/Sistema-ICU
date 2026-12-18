<?php

use CapitalSafi\Apariencia\Support\StudioTheme;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * T4: unifica preset/dark_preset en theme y aplica el lienzo del tema safi.
 *
 * Si el preset era null con colores a mano (primario distinto del default),
 * theme queda null y no se tocan colores. Un install fresco deja preset=null
 * porque ya no existe defaults.preset, pero el primario sí es el default → safi.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $map = [
            'capital_safi' => 'safi',
            'safi' => 'safi',
            'confianza' => 'confianza',
            'cielo' => 'cielo',
            'turquesa' => 'turquesa',
            'naturaleza' => 'naturaleza',
            'neutro' => 'neutro',
        ];

        $theme = 'safi';
        $preserveCustomColors = false;

        if ($this->migrator->exists('studio.preset')) {
            $this->migrator->update('studio.preset', function (mixed $preset) use (&$theme, &$preserveCustomColors, $map): mixed {
                if ($preset === null) {
                    $primary = $this->currentPrimary();

                    if ($primary !== null && $primary !== config('apariencia.defaults.primary')) {
                        $theme = null;
                        $preserveCustomColors = true;
                    } else {
                        $theme = 'safi';
                        $preserveCustomColors = false;
                    }

                    return $preset;
                }

                if (is_string($preset) && isset($map[$preset])) {
                    $theme = $map[$preset];
                }

                return $preset;
            });
        }

        if (! $this->migrator->exists('studio.theme')) {
            $this->migrator->add('studio.theme', $theme);
        } else {
            $this->migrator->update(
                'studio.theme',
                function (mixed $value) use ($map, $theme, $preserveCustomColors): ?string {
                    if ($preserveCustomColors) {
                        return null;
                    }

                    if (is_string($value) && isset($map[$value])) {
                        return $map[$value];
                    }

                    return is_string($theme) ? $theme : 'safi';
                },
            );
        }

        $this->migrator->deleteIfExists('studio.preset');
        $this->migrator->deleteIfExists('studio.dark_preset');

        if ($preserveCustomColors || $theme === null) {
            return;
        }

        foreach (StudioTheme::themeValues($theme) as $key => $value) {
            if ($key === 'theme') {
                continue;
            }

            if ($this->migrator->exists("studio.{$key}")) {
                $this->migrator->update("studio.{$key}", fn () => $value);
            } elseif (array_key_exists($key, config('apariencia.defaults', []))) {
                $this->migrator->add("studio.{$key}", $value);
            }
        }
    }

    protected function currentPrimary(): mixed
    {
        $primary = null;

        if (! $this->migrator->exists('studio.primary')) {
            return null;
        }

        $this->migrator->update('studio.primary', function (mixed $value) use (&$primary): mixed {
            $primary = $value;

            return $value;
        });

        return $primary;
    }
};
