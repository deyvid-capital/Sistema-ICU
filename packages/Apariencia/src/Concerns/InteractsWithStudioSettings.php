<?php

namespace CapitalSafi\Apariencia\Concerns;

use CapitalSafi\Apariencia\AparienciaPlugin;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use CapitalSafi\Apariencia\Support\Images\StudioImageProcessor;
use CapitalSafi\Apariencia\Support\StudioAppearanceEvents;
use CapitalSafi\Apariencia\Support\StudioAssets;
use CapitalSafi\Apariencia\Support\StudioPreferences;
use CapitalSafi\Apariencia\Support\StudioTheme;
use Illuminate\Support\Arr;

/**
 * Lets any settings page host the admin appearance editor: the tab's `studio`
 * state is filled from and saved to StudioSettings (everyone's default look),
 * separately from the page's own settings class.
 */
trait InteractsWithStudioSettings
{
    use ManagesStudioAppearance;

    protected bool $studioSettingsChanged = false;

    protected function fillStudioData(array $data): array
    {
        // The admin edits the shared defaults, never their own personal look.
        $data['studio'] = [
            ...collect(StudioSettings::fields())
                ->mapWithKeys(fn (string $field) => [$field => StudioPreferences::make()->globalValue($field) ?? StudioTheme::default($field)])
                ->all(),
            ...$this->studioEditorState(),
        ];

        return $data;
    }

    /**
     * Save the `studio` state and remove it, so the page's own settings never see it.
     */
    protected function saveStudioData(array $data): array
    {
        if (! $this->canManageStudioAppearance()) {
            return Arr::except($data, ['studio']);
        }

        $studio = $this->withTouchIcon(StudioTheme::sanitizeValues(Arr::only($data['studio'] ?? [], StudioSettings::fields())));
        unset($data['studio']);

        if ($studio === []) {
            return $data;
        }

        $settings = app(StudioSettings::class);
        $before = $settings->toArray();

        $settings->fill($studio)->save();
        $after = $settings->toArray();

        $this->studioSettingsChanged = $before != $after;

        // Imágenes reemplazadas o quitadas (también al restablecer): se borran
        // del disco si ya no las usa ningún perfil ni usuario.
        $deleted = StudioAssets::deleteUnused(collect(StudioAssets::KEYS)
            ->filter(fn (string $key) => ($before[$key] ?? null) !== ($after[$key] ?? null))
            ->mapWithKeys(fn (string $key) => [$key => $before[$key] ?? null])
            ->all());

        StudioAppearanceEvents::dispatch(
            $before,
            $after,
            $deleted,
            alcance: 'global',
            accion: $this->studioJustReset ? 'restablecido' : 'guardado',
        );
        $this->studioJustReset = false;

        return $data;
    }

    /**
     * Reload so the server renders the exact palette after a change.
     */
    protected function reloadIfStudioSettingsChanged(): void
    {
        if ($this->studioSettingsChanged) {
            $this->js('window.location.reload()');
        }
    }

    protected function studioEditableKeys(): array
    {
        return array_values(array_diff(
            StudioSettings::fields(),
            ['allow_personal', 'dark_mode', 'default_theme_mode'],
        ));
    }

    protected function studioProfileOwnerId(): int|string|null
    {
        return null;
    }

    protected function canManageStudioAppearance(): bool
    {
        return AparienciaPlugin::get()?->userCanCustomize() ?? false;
    }

    protected function studioResetValues(): array
    {
        return Arr::only(config('apariencia.defaults', []), $this->studioEditableKeys());
    }

    /**
     * El icono táctil (180×180) no lo envía el formulario: se deduce del favicon
     * guardado. Así nunca apunta a otro archivo ni queda uno huérfano: al
     * cambiar o quitar el favicon cambia también, y el anterior se borra.
     *
     * @param  array<string, mixed>  $studio
     * @return array<string, mixed>
     */
    protected function withTouchIcon(array $studio): array
    {
        unset($studio['favicon_touch']);

        if (! array_key_exists('favicon', $studio)) {
            return $studio;
        }

        $touch = is_string($studio['favicon']) ? StudioImageProcessor::touchIconPathFor($studio['favicon']) : null;

        if ($touch !== null && ! StudioAssets::storage('favicon_touch')->exists($touch)) {
            $touch = null;
        }

        $studio['favicon_touch'] = $touch;

        return $studio;
    }
}
