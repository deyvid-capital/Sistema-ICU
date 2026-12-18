<?php

namespace CapitalSafi\Apariencia\Filament\Pages;

use CapitalSafi\Apariencia\AparienciaPlugin;
use CapitalSafi\Apariencia\Concerns\ManagesStudioAppearance;
use CapitalSafi\Apariencia\Filament\StudioAppearanceEditor;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use CapitalSafi\Apariencia\Support\StudioAppearanceEvents;
use CapitalSafi\Apariencia\Support\StudioPreferences;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;

/**
 * A user's own look: the admin's default appearance, with their overrides on top.
 * Opened from the user menu; only available while the admin allows user skins.
 */
class MyAppearance extends SettingsPage
{
    use ManagesStudioAppearance;

    protected static string $settings = StudioSettings::class;

    protected static ?string $slug = 'mi-apariencia';

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return Filament::auth()->check()
            && AparienciaPlugin::get() !== null
            && AparienciaPlugin::get()->hasPersonalAppearance()
            && AparienciaPlugin::get()->userCanUsePersonalAppearance()
            && StudioPreferences::isUserCustomizationEnabled();
    }

    public function getTitle(): string|Htmlable
    {
        return __('My appearance');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('Only changes how the dashboard looks for you.');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Group::make(StudioAppearanceEditor::components(forUser: true))
                ->statePath('studio')
                ->columnSpanFull(),
        ]);
    }

    protected function fillForm(): void
    {
        $preferences = StudioPreferences::make();

        $this->form->fill([
            'studio' => [
                ...collect(StudioPreferences::userKeys())->mapWithKeys(fn (string $key) => [$key => $preferences->value($key)])->all(),
                ...$this->studioEditorState(),
            ],
        ]);
    }

    /**
     * La barra superior del editor ya guarda; ocultamos el «Guardar» de Filament.
     *
     * @return array<Action | ActionGroup>
     */
    public function getFormActions(): array
    {
        return [];
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();
        $preferences = StudioPreferences::make();
        $before = $preferences->userOverrides();
        $after = Arr::only($data['studio'] ?? [], StudioPreferences::userKeys());

        $preferences->saveForUser(Filament::auth()->id(), $after);

        StudioAppearanceEvents::dispatch(
            is_array($before) ? $before : [],
            $after,
            deletedPaths: [],
            alcance: 'personal',
            accion: $this->studioJustReset ? 'restablecido' : 'guardado',
        );
        $this->studioJustReset = false;

        $this->rememberData();
        $this->getSavedNotification()?->send();

        // Reload so the server renders the new look everywhere on the page.
        $this->js('window.location.reload()');
    }

    protected function studioEditableKeys(): array
    {
        return StudioPreferences::userKeys();
    }

    protected function studioProfileOwnerId(): int|string|null
    {
        return Filament::auth()->id();
    }

    protected function canManageStudioAppearance(): bool
    {
        return static::canAccess();
    }

    protected function studioResetValues(): array
    {
        // A user's default is whatever the admin set for everyone.
        return StudioPreferences::make()->globalValues();
    }
}
