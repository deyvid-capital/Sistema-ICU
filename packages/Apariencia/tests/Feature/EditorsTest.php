<?php

namespace CapitalSafi\Apariencia\Tests\Feature;

use CapitalSafi\Apariencia\AparienciaPlugin;
use CapitalSafi\Apariencia\Filament\Pages\ManageAppearance;
use CapitalSafi\Apariencia\Filament\Pages\MyAppearance;
use CapitalSafi\Apariencia\Models\StudioUserPreference;
use CapitalSafi\Apariencia\Settings\StudioSettings;
use CapitalSafi\Apariencia\Support\StudioPreferences;
use CapitalSafi\Apariencia\Support\StudioTheme;
use CapitalSafi\Apariencia\Tests\Fixtures\User;
use CapitalSafi\Apariencia\Tests\TestCase;
use Filament\Panel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

class EditorsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->install();
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('can_manage_studio')->default(false);
        });
    }

    protected function user(bool $manager = false): User
    {
        return User::create([
            'name' => 'Package user', 'email' => uniqid().'@example.test',
            'password' => bcrypt('password'), 'can_manage_studio' => $manager,
        ]);
    }

    public function test_global_editor_works_without_any_host_settings_page_or_roles(): void
    {
        $this->actingAs($this->user(true), 'studio');
        Livewire::test(ManageAppearance::class)
            ->assertSee('Profiles')
            ->assertSee('Theme')
            ->assertSee('Colors')
            ->assertSee('Text and layout')
            ->assertSee('Brand')
            ->assertDontSee('Sidebar Builder')
            ->assertDontSee('Quick setup')
            ->assertDontSee('Full customization')
            ->set('data.studio.primary', '#123456')
            ->set('data.studio.dark_primary', '#ABCDEF')
            ->call('save')->assertHasNoFormErrors();

        $settings = app(StudioSettings::class)->refresh();
        $this->assertSame('#123456', $settings->primary);
        $this->assertSame('#ABCDEF', $settings->dark_primary);
        $this->assertDatabaseCount('studio_user_preferences', 0);
    }

    public function test_saving_from_one_tab_keeps_values_from_the_others(): void
    {
        $this->actingAs($this->user(true), 'studio');

        Livewire::test(ManageAppearance::class)
            ->call('applyStudioTheme', 'turquesa')
            ->set('data.studio.font_size', 'xl')
            ->set('data.studio.density', 'compact')
            ->set('data.studio.topbar', true)
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(StudioSettings::class)->refresh();
        $this->assertSame('turquesa', $settings->theme);
        $this->assertSame('xl', $settings->font_size);
        $this->assertSame('compact', $settings->density);
        $this->assertTrue((bool) $settings->topbar);
        $this->assertSame('#008A83', $settings->primary);
    }

    public function test_validation_error_in_dark_colors_opens_that_tab_and_mode(): void
    {
        $this->actingAs($this->user(true), 'studio');

        $page = Livewire::test(ManageAppearance::class)
            ->set('data.studio.edit_mode', 'light')
            ->set('data.studio.dark_primary', 'not-a-color')
            ->call('save')
            ->assertHasFormErrors(['studio.dark_primary']);

        $this->assertSame('dark', $page->get('data.studio.edit_mode'));
        $this->assertSame('colores', $page->get('data.studio.studio_tab'));
    }

    public function test_applying_a_theme_from_the_page_saves_light_and_dark(): void
    {
        $this->actingAs($this->user(true), 'studio');

        Livewire::test(ManageAppearance::class)
            ->call('applyStudioTheme', 'turquesa')
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(StudioSettings::class)->refresh();
        $this->assertSame('turquesa', $settings->theme);
        $this->assertSame('#008A83', $settings->primary);
        $this->assertSame('#48B9B2', $settings->dark_primary);
        $this->assertSame('#008A83', $settings->sidebar_active_color);
        $this->assertNull($settings->sidebar_icon_color);
        $this->assertNull($settings->dark_sidebar_icon_color);
    }

    public function test_changing_a_color_by_hand_clears_the_theme(): void
    {
        $this->actingAs($this->user(true), 'studio');

        Livewire::test(ManageAppearance::class)
            ->call('applyStudioTheme', 'safi')
            ->set('data.studio.primary', '#123456')
            ->assertSet('data.studio.theme', null)
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(StudioSettings::class)->refresh();
        $this->assertNull($settings->theme);
        $this->assertSame('#123456', $settings->primary);
    }

    public function test_applying_a_theme_clears_previous_sidebar_icon_color(): void
    {
        $this->actingAs($this->user(true), 'studio');

        Livewire::test(ManageAppearance::class)
            ->set('data.studio.sidebar_icon_color', '#FF0000')
            ->set('data.studio.dark_sidebar_icon_color', '#00FF00')
            ->call('applyStudioTheme', 'cielo')
            ->assertSet('data.studio.sidebar_icon_color', null)
            ->assertSet('data.studio.dark_sidebar_icon_color', null)
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(StudioSettings::class)->refresh();
        $this->assertSame('cielo', $settings->theme);
        $this->assertNull($settings->sidebar_icon_color);
        $this->assertNull($settings->dark_sidebar_icon_color);
    }

    public function test_styles_emit_logo_plate_data_attribute_when_enabled(): void
    {
        $this->install();
        app(StudioSettings::class)->fill(['logo_plate' => 'always'])->save();
        StudioPreferences::make()->forget();

        $this->assertTrue(StudioTheme::logoPlate());
        $html = view('apariencia::styles')->render();
        $this->assertStringContainsString("studioLogoPlate = '1'", $html);

        app(StudioSettings::class)->fill(['logo_plate' => 'never'])->save();
        StudioPreferences::make()->forget();

        $this->assertFalse(StudioTheme::logoPlate());
        $html = view('apariencia::styles')->render();
        $this->assertStringContainsString("studioLogoPlate = '0'", $html);
    }

    public function test_appearance_editors_hide_filament_form_save_action(): void
    {
        $this->actingAs($this->user(true), 'studio');

        $global = Livewire::test(ManageAppearance::class);
        $this->assertSame([], $global->instance()->getFormActions());
        $global->assertSee(__('Save changes'));
        $global->assertSee('fi-studio-save-bar', false);
        // Filament sticky + z-index bajo el sidebar: la barra no debe ser
        // position:sticky propia con el mismo stacking que el drawer.
        $global->assertSee('filamentActionsSchemaComponent', false);

        $personal = Livewire::test(MyAppearance::class);
        $this->assertSame([], $personal->instance()->getFormActions());
        $personal->assertSee(__('Save changes'));
        $personal->assertSee('fi-studio-save-bar', false);
    }

    public function test_save_bar_stylesheet_stacks_below_the_sidebar_drawer(): void
    {
        $css = file_get_contents(dirname(__DIR__, 2).'/resources/dist/apariencia.css');

        $this->assertIsString($css);
        $this->assertStringContainsString('.fi-studio-save-bar.fi-sticky > .fi-ac', $css);
        $this->assertMatchesRegularExpression(
            '/\.fi-studio-save-bar\.fi-sticky\s*>\s*\.fi-ac\s*\{[^}]*z-index:\s*20/s',
            $css,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\.fi-studio-save-bar[^{]*\{[^}]*z-index:\s*30/s',
            $css,
        );
    }

    public function test_registered_pages_render_the_full_panel_layout_and_assets(): void
    {
        $this->actingAs($this->user(true), 'studio');
        $this->get(ManageAppearance::getUrl())
            ->assertOk()->assertSee('apariencia-styles', false)->assertSee('apariencia.css', false);
        $this->get(MyAppearance::getUrl())->assertOk()->assertSee('My appearance');
    }

    public function test_guests_and_regular_users_cannot_save_global_settings(): void
    {
        $this->assertFalse(ManageAppearance::canAccess());
        $this->actingAs($this->user(), 'studio');
        $this->assertFalse(ManageAppearance::canAccess());
        Livewire::test(ManageAppearance::class)->assertForbidden();
        AparienciaPlugin::get()->canCustomize(null);
        $this->assertFalse(AparienciaPlugin::get()->userCanCustomize());
    }

    public function test_personal_editor_uses_the_panel_guard_and_keeps_shared_defaults(): void
    {
        $webUser = $this->user();
        $panelUser = $this->user();
        auth()->guard('web')->login($webUser);
        auth()->guard('studio')->login($panelUser);
        StudioPreferences::make()->saveForUser($webUser->id, ['primary' => '#111111']);
        StudioPreferences::make()->saveForUser($panelUser->id, ['primary' => '#222222']);

        $this->assertTrue(MyAppearance::canAccess());
        $this->assertSame('#222222', StudioTheme::color('primary'));
        Livewire::test(MyAppearance::class)
            ->set('data.studio.primary', '#333333')->call('save')->assertHasNoFormErrors();

        $this->assertSame('#333333', StudioUserPreference::where('user_id', $panelUser->id)->first()->data['primary']);
        $this->assertSame('#111111', StudioUserPreference::where('user_id', $webUser->id)->first()->data['primary']);
        $this->assertSame(config('apariencia.defaults.primary'), app(StudioSettings::class)->refresh()->primary);
    }

    public function test_pages_can_be_disabled_independently(): void
    {
        $this->actingAs($this->user(true), 'studio');
        AparienciaPlugin::get()->settingsPage(false);
        $this->assertFalse(ManageAppearance::canAccess());
        $this->assertTrue(MyAppearance::canAccess());
        AparienciaPlugin::get()->personalAppearance(false);
        $this->assertFalse(MyAppearance::canAccess());
    }

    public function test_disabling_editors_omits_their_routes_and_user_menu_item(): void
    {
        $this->actingAs($this->user(true), 'studio');
        $panel = Panel::make()->id('without-editors')->path('without-editors')
            ->plugin(AparienciaPlugin::make()->settingsPage(false)->personalAppearance(false));

        $this->assertNotContains(ManageAppearance::class, $panel->getPages());
        $this->assertNotContains(MyAppearance::class, $panel->getPages());
        $this->assertArrayNotHasKey('studio-appearance', $panel->getUserMenuItems());
    }

    public function test_global_save_rechecks_permission_after_the_page_was_opened(): void
    {
        $this->actingAs($this->user(true), 'studio');
        $page = Livewire::test(ManageAppearance::class)->set('data.studio.primary', '#123456');
        AparienciaPlugin::get()->canCustomize(fn (): bool => false);
        $page->call('save')->assertForbidden();
        $this->assertSame(config('apariencia.defaults.primary'), app(StudioSettings::class)->refresh()->primary);
    }
}
