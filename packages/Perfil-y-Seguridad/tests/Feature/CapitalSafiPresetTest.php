<?php

namespace CapitalSafi\Breezy\Tests\Feature;

use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Tests\Fixtures\TestUser;
use CapitalSafi\Breezy\Tests\TestCase;
use Filament\Support\Facades\FilamentAsset;
use PHPUnit\Framework\Attributes\Test;

class CapitalSafiPresetTest extends TestCase
{
    #[Test]
    public function preset_applies_the_organization_defaults(): void
    {
        app()->setLocale('es');

        $plugin = BreezyPlugin::capitalSafi();
        $user = new TestUser;

        $this->assertSame('mi-perfil', $plugin->slug());
        $this->assertFalse($plugin->hasAvatars());
        $this->assertTrue($plugin->getPasswordUpdateRequiresCurrent());
        $this->assertTrue($plugin->isPasswordRevealable());
        $this->assertTrue($plugin->twoFactorAuthenticationEnabled());
        $this->assertFalse($plugin->hasRecoveryCodes($user));
        $this->assertTrue($plugin->shouldUseSetupWizard());
        $this->assertSame('Microsoft Authenticator', $plugin->getPrimaryAuthenticatorApp()?->name);
        $this->assertFalse($plugin->isTwoFactorRequired($user));
        $this->assertTrue($plugin->canDisableTwoFactor($user));
    }

    #[Test]
    public function chaining_on_the_preset_only_changes_what_is_passed(): void
    {
        $plugin = BreezyPlugin::capitalSafi()
            ->twoFactor(required: true, canDisable: fn (): bool => false);

        $user = new TestUser;

        $this->assertTrue($plugin->isTwoFactorRequired($user));
        $this->assertFalse($plugin->canDisableTwoFactor($user));
        $this->assertFalse($plugin->hasRecoveryCodes($user), 'El preset apagó los códigos; encadenar no debe volver a encenderlos.');
        $this->assertSame('Microsoft Authenticator', $plugin->getPrimaryAuthenticatorApp()?->name);
    }

    #[Test]
    public function preset_does_not_load_translations_while_configuring_the_panel(): void
    {
        $translator = app('translator');
        (fn () => $this->loaded = [])->call($translator);

        $plugin = BreezyPlugin::capitalSafi();

        $loaded = (fn (): array => $this->loaded)->call($translator);
        $this->assertArrayNotHasKey('filament-breezy', $loaded, 'Traducir al configurar el panel deja en caché el grupo vacío en la app.');

        app()->setLocale('es');
        $this->assertSame('Mi perfil', $plugin->getUserMenuLabel());
    }

    #[Test]
    public function setup_wizard_styles_are_registered_as_a_filament_asset(): void
    {
        $ids = collect(FilamentAsset::getStyles(['capitalsafi/filament-breezy']))
            ->map(fn ($asset): string => $asset->getId())
            ->all();

        $this->assertContains('filament-breezy', $ids);
        $this->assertFileExists(dirname(__DIR__, 2).'/resources/css/breezy.css');
    }
}
