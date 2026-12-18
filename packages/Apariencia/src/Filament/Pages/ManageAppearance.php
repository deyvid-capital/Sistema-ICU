<?php

namespace CapitalSafi\Apariencia\Filament\Pages;

use BackedEnum;
use CapitalSafi\Apariencia\AparienciaPlugin;
use CapitalSafi\Apariencia\Concerns\InteractsWithStudioSettings;
use CapitalSafi\Apariencia\Filament\StudioAppearanceEditor;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

/** The global editor for applications that do not have a settings page of their own. */
class ManageAppearance extends SettingsPage
{
    use InteractsWithStudioSettings;

    protected static string $settings = StudioSettings::class;

    protected static ?string $slug = 'apariencia';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    public static function shouldRegisterNavigation(): bool
    {
        return (AparienciaPlugin::get()?->hasSettingsNavigation() ?? false) && static::canAccess();
    }

    public static function canAccess(): bool
    {
        $plugin = AparienciaPlugin::get();

        return Filament::auth()->check()
            && ($plugin?->hasSettingsPage() ?? false)
            && $plugin->userCanCustomize();
    }

    public static function getNavigationLabel(): string
    {
        return __('Dashboard appearance');
    }

    public function getTitle(): string|Htmlable
    {
        return __('Dashboard appearance');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Group::make(StudioAppearanceEditor::components(forUser: false))
                ->statePath('studio')
                ->columnSpanFull(),
        ]);
    }

    protected function fillForm(): void
    {
        $this->form->fill($this->fillStudioData([]));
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

        $this->saveStudioData($this->form->getState());
        $this->rememberData();
        $this->getSavedNotification()?->send();
        $this->reloadIfStudioSettingsChanged();
    }
}
