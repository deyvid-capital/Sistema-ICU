<?php

namespace CapitalSafi\Apariencia\Concerns;

use CapitalSafi\Apariencia\Models\StudioProfile;
use CapitalSafi\Apariencia\Support\StudioAssets;
use CapitalSafi\Apariencia\Support\StudioPreferences;
use CapitalSafi\Apariencia\Support\StudioTheme;
use Filament\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Profiles and "reset to default" for a page that hosts the appearance editor
 * under the data.studio state path. The page decides the scope: which keys it
 * edits, whose profiles it sees, and what "default" means.
 */
trait ManagesStudioAppearance
{
    /**
     * Se pulsó «Restablecer» y aún no se guardó. Es pública (y bloqueada) para
     * que Livewire la conserve hasta el guardado, que se registra como
     * «restablecido». Restablecer sin guardar no lanza ningún evento.
     */
    #[Locked]
    public bool $studioJustReset = false;

    /**
     * @return array<int, string>
     */
    abstract protected function studioEditableKeys(): array;

    /**
     * Owner of profiles saved from this page; null = shared with everyone.
     */
    abstract protected function studioProfileOwnerId(): int|string|null;

    /**
     * @return array<string, mixed>
     */
    abstract protected function studioResetValues(): array;

    abstract protected function canManageStudioAppearance(): bool;

    /**
     * @return Collection<int, StudioProfile>
     */
    public function getStudioProfiles(): Collection
    {
        $owner = $this->studioProfileOwnerId();

        return StudioProfile::query()
            ->when($owner === null, fn ($query) => $query->shared(), fn ($query) => $query->availableTo($owner))
            ->orderByRaw('user_id is null desc')
            ->orderBy('name')
            ->get();
    }

    public function canDeleteStudioProfile(StudioProfile $profile): bool
    {
        return $this->canManageStudioAppearance()
            && ($profile->user_id === StudioPreferences::userKey($this->studioProfileOwnerId())
                || ($profile->isShared() && $this->studioProfileOwnerId() === null));
    }

    public function applyStudioProfile(int $id): void
    {
        abort_unless($this->canManageStudioAppearance(), 403);

        $profile = $this->getStudioProfiles()->firstWhere('id', $id);

        if (! $profile) {
            return;
        }

        $values = StudioTheme::sanitizeValues(Arr::only($profile->data ?? [], $this->studioProfileKeys()));

        // Profiles created before text controls took their foregrounds from gray.
        foreach (['' => 'gray_palette', 'dark_' => 'dark_gray_palette'] as $prefix => $palette) {
            if (isset($values[$palette])) {
                $values[$prefix.'text_color'] ??= $prefix ? '#FFFFFF' : $values[$palette][950];
                $values[$prefix.'muted_text_color'] ??= $values[$palette][$prefix ? 400 : 500];
            }
        }

        if ($this->studioProfileOwnerId() !== null) {
            $values = StudioPreferences::cleanOverrides($values);
        }

        $this->setStudioState($values);

        Notification::make()
            ->title(__('Profile ":name" applied. Save to keep it.', ['name' => $profile->name]))
            ->success()
            ->send();
    }

    public function deleteStudioProfile(int $id): void
    {
        abort_unless($this->canManageStudioAppearance(), 403);

        $profile = $this->getStudioProfiles()->firstWhere('id', $id);

        if (! $profile || ! $this->canDeleteStudioProfile($profile)) {
            return;
        }

        $images = collect($profile->data ?? [])->only(StudioAssets::KEYS)->all();

        $profile->delete();

        StudioAssets::deleteUnused($images);

        Notification::make()->title(__('Profile deleted'))->success()->send();
    }

    public function saveStudioProfile(string $name): void
    {
        abort_unless($this->canManageStudioAppearance(), 403);

        $owner = StudioPreferences::userKey($this->studioProfileOwnerId());
        $name = mb_substr(trim(strip_tags($name)), 0, config('apariencia.profiles.name_max_length', 40));

        if ($name === '') {
            return;
        }

        $existing = StudioProfile::query()->where('user_id', $owner)->where('name', $name)->exists();

        if (! $existing && $owner !== null && StudioProfile::query()->where('user_id', $owner)->count() >= config('apariencia.profiles.max_per_user', 20)) {
            Notification::make()->title(__('You have reached the profile limit. Delete one first.'))->danger()->send();

            return;
        }

        StudioProfile::query()->updateOrCreate(
            ['user_id' => $owner, 'name' => $name],
            ['data' => StudioTheme::sanitizeValues(Arr::only($this->data['studio'] ?? [], $this->studioProfileKeys()))],
        );

        Notification::make()->title(__('Profile ":name" saved', ['name' => $name]))->success()->send();
    }

    public function resetStudioAppearance(): void
    {
        abort_unless($this->canManageStudioAppearance(), 403);

        // Conserva edit_mode / pestaña; solo restaura el look guardable.
        $this->setStudioState([
            ...$this->studioResetValues(),
            'edit_mode' => ($this->data['studio']['edit_mode'] ?? null) === 'dark' ? 'dark' : 'light',
        ]);

        $this->studioJustReset = true;

        Notification::make()->title(__('Default look restored. Save to keep it.'))->success()->send();
    }

    public function applyStudioTheme(string $theme): void
    {
        abort_unless($this->canManageStudioAppearance(), 403);

        if (! array_key_exists($theme, config('apariencia.themes', []))) {
            return;
        }

        $values = StudioTheme::sanitizeValues(StudioTheme::themeValues($theme));

        if ($this->studioProfileOwnerId() !== null) {
            $values = StudioPreferences::cleanOverrides($values);
        }

        $this->setStudioState($values);
    }

    /**
     * Claves que guarda un perfil: el "look", sin los ajustes de marca (favicon
     * y barra superior), que son únicos del sistema.
     *
     * @return array<int, string>
     */
    protected function studioProfileKeys(): array
    {
        return array_values(array_diff($this->studioEditableKeys(), [
            'favicon', 'favicon_touch', 'logo_light', 'logo_dark', 'logo_height', 'logo_plate', 'topbar',
        ]));
    }

    protected function setStudioState(array $values): void
    {
        $this->data['studio'] = array_replace($this->data['studio'] ?? [], $values);
    }

    /**
     * Editor-only state that is never saved.
     *
     * @return array<string, mixed>
     */
    protected function studioEditorState(): array
    {
        return ['edit_mode' => 'light', 'studio_tab' => 'tema'];
    }

    /**
     * Pestaña del editor donde vive cada clave (para abrirla ante un error).
     */
    protected function studioTabForKey(string $key): string
    {
        $base = str_starts_with($key, 'dark_') ? substr($key, 5) : $key;

        return match (true) {
            in_array($base, ['dark_mode', 'default_theme_mode', 'theme'], true) => 'tema',
            in_array($base, ['font_size', 'font_latin', 'density', 'radius', 'sidebar_style', 'skin'], true) => 'texto',
            in_array($base, ['topbar', 'favicon', 'favicon_touch', 'logo_light', 'logo_dark', 'logo_height', 'logo_plate'], true) => 'marca',
            in_array($base, ['allow_personal'], true) => 'perfiles',
            default => 'colores',
        };
    }

    protected function onValidationError(ValidationException $exception): void
    {
        foreach (array_keys($exception->errors()) as $path) {
            if (! str_starts_with($path, 'data.studio.')) {
                continue;
            }

            $key = explode('.', substr($path, strlen('data.studio.')))[0];
            $tab = $this->studioTabForKey($key);
            $this->data['studio']['studio_tab'] = $tab;

            foreach (['light', 'dark'] as $mode) {
                if (in_array($key, config("apariencia.theme_keys.{$mode}", []), true)) {
                    $this->data['studio']['edit_mode'] = $mode;
                    break;
                }
            }

            // Abrir la pestaña vía query string (persistTabInQueryString).
            $this->js(
                '(() => { const u = new URL(window.location.href); u.searchParams.set("studio-tab", '
                .json_encode($tab)
                .'); window.history.replaceState({}, "", u); window.dispatchEvent(new PopStateEvent("popstate")); })()'
            );

            break;
        }

        parent::onValidationError($exception);
    }
}
