<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Ajustes propios del fork de Capital SAFI: barra superior, favicon y colores
 * de íconos / ítem activo del sidebar para cada modo.
 */
return new class extends SettingsMigration
{
    protected array $keys = [
        'topbar',
        'favicon',
        'sidebar_icon_color',
        'dark_sidebar_icon_color',
        'sidebar_active_color',
        'dark_sidebar_active_color',
    ];

    public function up(): void
    {
        foreach ($this->keys as $key) {
            if (! $this->migrator->exists("studio.{$key}")) {
                $this->migrator->add("studio.{$key}", config("apariencia.defaults.{$key}"));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->keys as $key) {
            $this->migrator->deleteIfExists("studio.{$key}");
        }
    }
};
