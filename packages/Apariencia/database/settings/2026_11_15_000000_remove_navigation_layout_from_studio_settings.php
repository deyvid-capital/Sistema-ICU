<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * El organizador del sidebar se eliminó: la clave ya no existe en StudioSettings.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->deleteIfExists('studio.navigation_layout');
    }
};
