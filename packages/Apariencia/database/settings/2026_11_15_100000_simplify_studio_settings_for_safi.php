<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * T3: quita vidrio/neón/aurora/árabe/user_skins y deja allow_personal.
 */
return new class extends SettingsMigration
{
    /**
     * @var list<string>
     */
    protected array $removed = [
        'font_arabic',
        'glass_blur',
        'glass_opacity',
        'glass_auto_readability',
        'glass_refraction',
        'dark_glass_blur',
        'dark_glass_opacity',
        'dark_glass_auto_readability',
        'dark_glass_refraction',
        'glow_intensity',
        'dark_glow_intensity',
        'backdrop_intensity',
        'dark_backdrop_intensity',
        'backdrop_color_1',
        'backdrop_color_2',
        'backdrop_color_3',
        'dark_backdrop_color_1',
        'dark_backdrop_color_2',
        'dark_backdrop_color_3',
        'backdrop_angle',
        'dark_backdrop_angle',
        'aurora_speed',
        'dark_aurora_speed',
        'aurora_animated',
        'dark_aurora_animated',
        'user_skins',
    ];

    public function up(): void
    {
        $allowPersonal = true;

        if ($this->migrator->exists('studio.user_skins')) {
            $this->migrator->update('studio.user_skins', function (mixed $skins) use (&$allowPersonal): mixed {
                // Solo desactivar si el admin había dejado la lista vacía a propósito.
                // null (defaults antiguos ya no en config) sigue permitiendo «Mi apariencia».
                if (is_array($skins)) {
                    $allowPersonal = $skins !== [];
                }

                return $skins;
            });
        }

        if (! $this->migrator->exists('studio.allow_personal')) {
            $this->migrator->add('studio.allow_personal', $allowPersonal);
        }

        foreach ($this->removed as $key) {
            $this->migrator->deleteIfExists("studio.{$key}");
        }

        foreach (['skin', 'dark_skin'] as $key) {
            if ($this->migrator->exists("studio.{$key}")) {
                $this->migrator->update("studio.{$key}", fn (mixed $value): string => in_array($value, ['classic', 'soft'], true) ? $value : 'classic');
            }
        }

        foreach (['backdrop', 'dark_backdrop'] as $key) {
            if ($this->migrator->exists("studio.{$key}")) {
                $this->migrator->update("studio.{$key}", fn (mixed $value): string => in_array($value, ['none', 'image'], true) ? $value : 'none');
            }
        }

        if ($this->migrator->exists('studio.sidebar_style')) {
            $this->migrator->update('studio.sidebar_style', fn (mixed $value): string => $value === 'floating' ? 'classic' : (string) $value);
        }

        foreach (['preset', 'dark_preset'] as $key) {
            if ($this->migrator->exists("studio.{$key}")) {
                $this->migrator->update("studio.{$key}", fn (mixed $value): ?string => ($value === null || $value === 'capital_safi') ? $value : 'capital_safi');
            }
        }
    }
};
