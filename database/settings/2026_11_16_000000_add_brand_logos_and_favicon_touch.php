<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('studio.logo_light')) {
            $this->migrator->add('studio.logo_light', null);
        }

        if (! $this->migrator->exists('studio.logo_dark')) {
            $this->migrator->add('studio.logo_dark', null);
        }

        if (! $this->migrator->exists('studio.logo_height')) {
            $this->migrator->add('studio.logo_height', config('apariencia.defaults.logo_height', '2.5rem'));
        }

        if (! $this->migrator->exists('studio.favicon_touch')) {
            $this->migrator->add('studio.favicon_touch', null);
        }

        // bool → auto|always|never
        if ($this->migrator->exists('studio.logo_plate')) {
            $this->migrator->update('studio.logo_plate', function (mixed $current): string {
                if (in_array($current, ['auto', 'always', 'never'], true)) {
                    return $current;
                }

                return filter_var($current, FILTER_VALIDATE_BOOLEAN) ? 'auto' : 'never';
            });
        } else {
            $this->migrator->add('studio.logo_plate', 'auto');
        }
    }
};
