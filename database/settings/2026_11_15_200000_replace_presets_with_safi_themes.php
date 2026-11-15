<?php

use CapitalSafi\Apariencia\Support\StudioTheme;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * T4: unifica preset/dark_preset en theme y aplica el lienzo del tema safi.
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

        if ($this->migrator->exists('studio.preset')) {
            $this->migrator->update('studio.preset', function (mixed $preset) use (&$theme, $map): mixed {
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
                fn (mixed $value): string => (is_string($value) && isset($map[$value])) ? $map[$value] : 'safi',
            );
        }

        $this->migrator->deleteIfExists('studio.preset');
        $this->migrator->deleteIfExists('studio.dark_preset');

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
};
