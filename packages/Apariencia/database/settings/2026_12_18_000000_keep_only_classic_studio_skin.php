<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * El estilo «Suave» (soft) se quitó: el panel queda siempre en «Clásico».
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['skin', 'dark_skin'] as $key) {
            if ($this->migrator->exists("studio.{$key}")) {
                $this->migrator->update("studio.{$key}", fn (mixed $value): string => 'classic');
            }
        }
    }
};
