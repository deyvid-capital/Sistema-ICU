<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * OBS-005: placa clara detrás del logo en modo oscuro (legibilidad).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('studio.logo_plate')) {
            $this->migrator->add('studio.logo_plate', config('apariencia.defaults.logo_plate', true));
        }
    }
};
