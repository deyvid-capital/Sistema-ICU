<?php

namespace CapitalSafi\Apariencia\Tests\Feature;

use CapitalSafi\Apariencia\Filament\Pages\ManageAppearance;
use CapitalSafi\Apariencia\Filament\Pages\MyAppearance;
use CapitalSafi\Apariencia\Models\StudioProfile;
use CapitalSafi\Apariencia\Models\StudioUserPreference;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use CapitalSafi\Apariencia\Support\StudioAssets;
use CapitalSafi\Apariencia\Support\StudioPreferences;
use CapitalSafi\Apariencia\Support\StudioTheme;
use CapitalSafi\Apariencia\Tests\Fixtures\User;
use CapitalSafi\Apariencia\Tests\Fixtures\UuidUser;
use CapitalSafi\Apariencia\Tests\TestCase;
use Filament\Enums\UserMenuPosition;
use Filament\Facades\Filament;
use Filament\FontProviders\GoogleFontProvider;
use Filament\FontProviders\LocalFontProvider;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * Funciones propias de Capital SAFI.
 */
class CapitalSafiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        Storage::fake('public');
    }

    public function test_lato_is_served_locally_and_other_fonts_come_from_google(): void
    {
        $panel = Filament::getPanel('studio');

        $this->assertSame('Lato', $panel->getFontFamily());
        $this->assertSame(LocalFontProvider::class, $panel->getFontProvider());
        $this->assertStringContainsString('apariencia-fonts.css', (string) $panel->getFontUrl());

        $this->setStudio(['font_latin' => 'Inter']);

        $this->assertSame('Inter', $panel->getFontFamily());
        $this->assertSame(GoogleFontProvider::class, $panel->getFontProvider());
        $this->assertNull($panel->getFontUrl());
    }

    public function test_editor_does_not_load_extra_google_font_links_for_lato(): void
    {
        $this->actingAs($this->manager(), 'studio');
        app()->setLocale('es');

        $this->get(ManageAppearance::getUrl())
            ->assertOk()
            ->assertDontSee('rel="stylesheet" data-studio-font', false)
            ->assertDontSee('family=Cairo', false);
    }

    /**
     * Blade no compila directivas dentro de los atributos de una etiqueta
     * `<x-componente>`: un `@js(...)` ahí llega tal cual al navegador y rompe Alpine.
     */
    public function test_theme_cards_render_valid_alpine_expressions(): void
    {
        $this->actingAs($this->manager(), 'studio');

        $this->get(ManageAppearance::getUrl())
            ->assertOk()
            ->assertDontSee('@js(', false)
            ->assertSee("selected === 'safi'", false);
    }

    public function test_removed_skins_and_backdrops_fall_back_to_defaults(): void
    {
        $this->setStudio([
            'skin' => 'glass',
            'dark_skin' => 'neon',
            'backdrop' => 'aurora',
            'dark_backdrop' => 'mesh',
            'sidebar_style' => 'floating',
        ]);

        $this->assertSame('classic', StudioTheme::skin());
        $this->assertSame('classic', StudioTheme::skin(dark: true));
        $this->assertSame('none', StudioTheme::backdrop());
        $this->assertSame('none', StudioTheme::backdrop(dark: true));
        $this->assertSame('classic', StudioTheme::sidebarStyle());
    }

    public function test_soft_skin_was_removed_and_falls_back_to_classic(): void
    {
        $this->setStudio(['skin' => 'soft', 'dark_skin' => 'soft']);

        $this->assertSame('classic', StudioTheme::skin());
        $this->assertSame('classic', StudioTheme::skin(dark: true));
        $this->assertSame([], StudioPreferences::cleanOverrides(['skin' => 'soft', 'dark_skin' => 'soft']));
    }

    public function test_settings_migration_stores_classic_skin(): void
    {
        $this->setStudio(['skin' => 'soft', 'dark_skin' => 'soft']);

        (require dirname(__DIR__, 2).'/database/settings/2026_12_18_000000_keep_only_classic_studio_skin.php')->up();

        $settings = app(StudioSettings::class)->refresh();
        $this->assertSame('classic', $settings->skin);
        $this->assertSame('classic', $settings->dark_skin);
    }

    public function test_editors_do_not_offer_a_skin_choice(): void
    {
        $this->actingAs($this->manager(), 'studio');

        $this->get(ManageAppearance::getUrl())->assertOk()->assertDontSee('fi-studio-skin-options', false);
        $this->get(MyAppearance::getUrl())->assertOk()->assertDontSee('fi-studio-skin-options', false);

        Livewire::test(ManageAppearance::class)->assertFormFieldExists('studio.sidebar_style')->assertFormFieldDoesNotExist('studio.skin')->assertFormFieldDoesNotExist('studio.dark_skin');
    }

    public function test_allow_personal_toggle_controls_my_appearance(): void
    {
        $this->createUsersTable();
        $user = User::create([
            'name' => 'User',
            'email' => 'user@example.test',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($user, 'studio');

        $this->assertTrue(MyAppearance::canAccess());

        $this->setStudio(['allow_personal' => false]);

        $this->assertFalse(MyAppearance::canAccess());
    }

    public function test_personal_appearance_works_with_uuid_users(): void
    {
        $this->createUsersTable(uuid: true);
        $user = UuidUser::create(['name' => 'UUID', 'email' => 'uuid@example.test', 'password' => bcrypt('password')]);
        $this->actingAs($user, 'studio');

        $this->assertTrue(MyAppearance::canAccess());
        Livewire::test(MyAppearance::class)
            ->set('data.studio.primary', '#334455')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('#334455', StudioUserPreference::where('user_id', $user->id)->first()->data['primary']);
        StudioPreferences::make()->forget();
        $this->assertSame('#334455', StudioTheme::color('primary'));

        Livewire::test(MyAppearance::class)->call('saveStudioProfile', 'Mi perfil');
        $this->assertSame($user->id, StudioProfile::where('name', 'Mi perfil')->first()->user_id);
    }

    public function test_integer_user_ids_still_work_with_the_text_column(): void
    {
        $user = $this->manager();
        $this->actingAs($user, 'studio');

        StudioPreferences::make()->saveForUser($user->id, ['primary' => '#222222']);

        $this->assertSame('#222222', StudioTheme::color('primary'));
    }

    public function test_top_bar_setting_moves_the_user_menu(): void
    {
        $panel = Filament::getPanel('studio');

        $this->assertFalse($panel->hasTopbar());
        $this->assertSame(UserMenuPosition::Sidebar, $panel->getUserMenuPosition());

        $this->setStudio(['topbar' => true]);

        $this->assertTrue($panel->hasTopbar());
        $this->assertSame(UserMenuPosition::Topbar, $panel->getUserMenuPosition());
    }

    public function test_theme_switcher_is_only_hidden_by_a_forced_mode(): void
    {
        $panel = Filament::getPanel('studio');

        $this->assertTrue($panel->hasDarkMode());
        $this->assertFalse($panel->hasDarkModeForced());

        $this->setStudio(['dark_mode' => 'light']);
        $this->assertFalse($panel->hasDarkMode());

        $this->setStudio(['dark_mode' => 'dark']);
        $this->assertTrue($panel->hasDarkModeForced());
    }

    public function test_uploaded_favicon_replaces_the_panel_favicon_and_falls_back(): void
    {
        $this->actingAs($this->manager(), 'studio');

        $this->get(ManageAppearance::getUrl())
            ->assertOk()
            ->assertSee('/favicon-de-respaldo.ico', false);

        Storage::disk('public')->put('apariencia/marca/favicon.png', 'png');
        $this->setStudio(['favicon' => 'apariencia/marca/favicon.png']);

        $this->get(ManageAppearance::getUrl())
            ->assertOk()
            ->assertSee('apariencia/marca/favicon.png', false)
            ->assertDontSee('/favicon-de-respaldo.ico', false);
    }

    public function test_saving_a_new_favicon_deletes_the_previous_file(): void
    {
        $this->actingAs($this->manager(), 'studio');
        Storage::disk('public')->put('apariencia/marca/viejo.png', 'png');
        Storage::disk('public')->put('apariencia/marca/nuevo.png', 'png');
        $this->setStudio(['favicon' => 'apariencia/marca/viejo.png']);

        Livewire::test(ManageAppearance::class)
            ->set('data.studio.favicon', ['nuevo' => 'apariencia/marca/nuevo.png'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('apariencia/marca/nuevo.png', app(StudioSettings::class)->refresh()->favicon);
        Storage::disk('public')->assertMissing('apariencia/marca/viejo.png');
        Storage::disk('public')->assertExists('apariencia/marca/nuevo.png');
    }

    public function test_reset_and_save_deletes_images_that_no_profile_uses(): void
    {
        $this->actingAs($this->manager(), 'studio');
        Storage::disk('public')->put('apariencia/marca/favicon.png', 'png');
        Storage::disk('public')->put('apariencia/fondos/claro.jpg', 'jpg');
        Storage::disk('public')->put('apariencia/fondos/oscuro.jpg', 'jpg');
        $this->setStudio([
            'favicon' => 'apariencia/marca/favicon.png',
            'backdrop' => 'image', 'backdrop_image' => 'apariencia/fondos/claro.jpg',
            'dark_backdrop' => 'image', 'dark_backdrop_image' => 'apariencia/fondos/oscuro.jpg',
        ]);
        $profile = StudioProfile::create(['name' => 'Con fondo', 'data' => ['backdrop' => 'image', 'backdrop_image' => 'apariencia/fondos/claro.jpg']]);

        Livewire::test(ManageAppearance::class)
            ->call('resetStudioAppearance')
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(StudioSettings::class)->refresh();
        $this->assertNull($settings->favicon);
        $this->assertNull($settings->backdrop_image);
        Storage::disk('public')->assertMissing('apariencia/marca/favicon.png');
        Storage::disk('public')->assertMissing('apariencia/fondos/oscuro.jpg');
        // Lo sigue usando un perfil guardado: no se borra todavía.
        Storage::disk('public')->assertExists('apariencia/fondos/claro.jpg');

        Livewire::test(ManageAppearance::class)->call('deleteStudioProfile', $profile->id);

        Storage::disk('public')->assertMissing('apariencia/fondos/claro.jpg');
    }

    public function test_profiles_do_not_store_brand_settings(): void
    {
        $this->actingAs($this->manager(), 'studio');
        Storage::disk('public')->put('apariencia/marca/favicon.png', 'png');
        $this->setStudio(['favicon' => 'apariencia/marca/favicon.png', 'topbar' => true]);

        Livewire::test(ManageAppearance::class)->call('saveStudioProfile', 'Sin marca');

        $data = StudioProfile::where('name', 'Sin marca')->first()->data;
        $this->assertArrayNotHasKey('favicon', $data);
        $this->assertArrayNotHasKey('topbar', $data);
    }

    public function test_image_paths_outside_their_folder_are_rejected(): void
    {
        Storage::disk('public')->put('.env', 'secreto');
        Storage::disk('public')->put('otra-carpeta/archivo.png', 'png');

        $this->assertNull(StudioAssets::cleanPath('favicon', '../.env'));
        $this->assertNull(StudioAssets::cleanPath('favicon', 'otra-carpeta/archivo.png'));
        $this->assertNull(StudioAssets::cleanPath('favicon', 'apariencia/marca/../../.env'));
        $this->assertSame('apariencia/marca/ok.png', StudioAssets::cleanPath('favicon', ['x' => 'apariencia/marca/ok.png']));

        StudioAssets::deleteUnused(['favicon' => '../.env', 'backdrop_image' => 'otra-carpeta/archivo.png']);

        Storage::disk('public')->assertExists('.env');
        Storage::disk('public')->assertExists('otra-carpeta/archivo.png');
        $this->assertSame(['favicon' => null], StudioTheme::sanitizeValues(['favicon' => '/etc/passwd']));
    }

    public function test_clean_command_removes_only_orphan_images(): void
    {
        Storage::disk('public')->put('apariencia/marca/usado.png', 'png');
        Storage::disk('public')->put('apariencia/marca/huerfano.png', 'png');
        Storage::disk('public')->put('apariencia/fondos/huerfano.jpg', 'jpg');
        $this->setStudio(['favicon' => 'apariencia/marca/usado.png']);

        $this->artisan('apariencia:limpiar', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('public')->assertExists('apariencia/marca/huerfano.png');

        $this->artisan('apariencia:limpiar')->assertSuccessful();

        Storage::disk('public')->assertExists('apariencia/marca/usado.png');
        Storage::disk('public')->assertMissing('apariencia/marca/huerfano.png');
        Storage::disk('public')->assertMissing('apariencia/fondos/huerfano.jpg');
    }

    public function test_sidebar_colors_are_optional_and_validated(): void
    {
        $this->assertSame(
            ['sidebar_icon_color' => '#64748B', 'sidebar_active_color' => null],
            StudioTheme::sanitizeValues(['sidebar_icon_color' => '#64748B', 'sidebar_active_color' => '', 'dark_sidebar_icon_color' => 'red; } body { display:none']),
        );

        $this->actingAs($this->manager(), 'studio');
        $this->setStudio(['sidebar_icon_color' => '#64748B', 'dark_sidebar_active_color' => '#48B9B2']);

        $this->get(ManageAppearance::getUrl())
            ->assertOk()
            ->assertSee('color: #64748B', false)
            ->assertSee('color-mix(in oklab, #48B9B2 14%, transparent)', false);
    }

    public function test_editor_is_in_spanish(): void
    {
        $this->actingAs($this->manager(), 'studio');
        app()->setLocale('es');

        $this->get(ManageAppearance::getUrl())
            ->assertOk()
            ->assertSee('Apariencia del panel')
            ->assertSee('Marca y barras')
            ->assertSee('Mostrar barra superior');
    }
}
