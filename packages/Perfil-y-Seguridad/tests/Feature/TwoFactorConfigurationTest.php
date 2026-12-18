<?php

namespace CapitalSafi\Breezy\Tests\Feature;

use CapitalSafi\Breezy\Events\TwoFactorCodeFailed;
use CapitalSafi\Breezy\Events\TwoFactorConfirmed;
use CapitalSafi\Breezy\Events\TwoFactorDisabled;
use CapitalSafi\Breezy\Livewire\TwoFactorAuthentication;
use CapitalSafi\Breezy\Pages\TwoFactorPage;
use CapitalSafi\Breezy\Tests\Fixtures\TestUser;
use CapitalSafi\Breezy\Tests\Fixtures\UuidUser;
use CapitalSafi\Breezy\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;

class TwoFactorConfigurationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createUsersTable();
        $this->runBreezySessionsMigration();
    }

    #[Test]
    public function recovery_codes_disabled_are_not_stored_or_accepted(): void
    {
        $plugin = filament('filament-breezy');
        $plugin->twoFactor(recoveryCodes: false);

        $user = $this->makeUser();
        $user->enableTwoFactorAuthentication();
        $user->refresh();

        $this->assertTrue($user->hasEnabledTwoFactor());
        $this->assertSame([], $user->generateRecoveryCodes());
        $this->assertNull($user->breezySession->getRawOriginal('two_factor_recovery_codes'));
        $this->assertFalse($plugin->verifyRecoveryCode('cualquier-codigo', $user));

        $user->breezySession->forceFill([
            'two_factor_recovery_codes' => ['aaaaaa-bbbbbb'],
        ])->save();
        $user->refresh();

        $this->assertNull($user->breezySession->getRawOriginal('two_factor_recovery_codes'));
    }

    #[Test]
    public function profile_hides_recovery_ui_when_disabled(): void
    {
        filament('filament-breezy')->twoFactor(recoveryCodes: false);

        $user = $this->makeUser();
        $this->actingAs($user);
        $user->enableTwoFactorAuthentication();
        $user->confirmTwoFactorAuthentication();

        Livewire::test(TwoFactorAuthentication::class)
            ->assertSuccessful()
            ->assertDontSee(__('filament-breezy::default.profile.2fa.actions.regenerate_codes'))
            ->assertActionHidden('regenerateCodes')
            ->call('toggleRecoveryCodes')
            ->assertSet('showRecoveryCodes', false);

        $this->assertTrue(
            Livewire::test(TwoFactorAuthentication::class)->get('recoveryCodes')->isEmpty()
        );
    }

    #[Test]
    public function challenge_hides_recovery_link_when_disabled(): void
    {
        filament('filament-breezy')->twoFactor(recoveryCodes: false);

        $user = $this->makeUser();
        $this->actingAs($user);
        $user->enableTwoFactorAuthentication();
        $user->breezySession->confirm();
        session()->forget('breezy_session_id');

        Livewire::test(TwoFactorPage::class)
            ->assertSuccessful()
            ->assertDontSee(__('filament-breezy::default.two_factor.recovery_code_link'))
            ->set('usingRecoveryCode', true)
            ->assertSet('usingRecoveryCode', false);
    }

    #[Test]
    public function disable_two_factor_is_not_callable_from_livewire_without_password(): void
    {
        filament('filament-breezy')->twoFactor(recoveryCodes: false);

        $user = $this->makeUser();
        $this->actingAs($user);
        $user->enableTwoFactorAuthentication();
        $user->confirmTwoFactorAuthentication();

        // Método protegido: Livewire no lo expone al navegador.
        try {
            Livewire::test(TwoFactorAuthentication::class)->call('disableTwoFactor');
            $this->fail('Expected MethodNotFoundException for protected disableTwoFactor().');
        } catch (MethodNotFoundException) {
            // esperado
        }

        $this->assertTrue($user->fresh()->hasConfirmedTwoFactor());

        // Sin contraseña confirmada, la acción no desactiva (pide confirmación).
        Livewire::test(TwoFactorAuthentication::class)
            ->callAction('disable')
            ->assertHasErrors();

        $this->assertTrue($user->fresh()->hasConfirmedTwoFactor());
    }

    #[Test]
    public function can_disable_hides_button_and_rejects_on_server(): void
    {
        filament('filament-breezy')->twoFactor(
            recoveryCodes: false,
            canDisable: fn (): bool => false,
        );

        $user = $this->makeUser();
        $this->actingAs($user);
        $user->enableTwoFactorAuthentication();
        $user->confirmTwoFactorAuthentication();

        Livewire::test(TwoFactorAuthentication::class)
            ->assertActionHidden('disable');

        $this->assertFalse(filament('filament-breezy')->canDisableTwoFactor($user));

        // Con contraseña ya confirmada, la acción sigue oculta y el 2FA intacto.
        session(['auth.password_confirmed_at' => time()]);
        Livewire::test(TwoFactorAuthentication::class)
            ->assertActionHidden('disable');

        $this->assertTrue($user->fresh()->hasConfirmedTwoFactor());
    }

    #[Test]
    public function events_fire_once_for_confirm_disable_and_failed_challenge(): void
    {
        filament('filament-breezy')->twoFactor(recoveryCodes: false);

        Event::fake([TwoFactorConfirmed::class, TwoFactorDisabled::class, TwoFactorCodeFailed::class]);

        $user = $this->makeUser();
        $this->actingAs($user);
        $user->enableTwoFactorAuthentication();
        $user->confirmTwoFactorAuthentication();

        Event::assertDispatchedTimes(TwoFactorConfirmed::class, 1);

        $user->disableTwoFactorAuthentication();
        Event::assertDispatchedTimes(TwoFactorDisabled::class, 1);

        $user->enableTwoFactorAuthentication();
        $user->breezySession->update(['two_factor_confirmed_at' => now()]);
        session()->forget('breezy_session_id');

        Livewire::test(TwoFactorPage::class)
            ->fillForm(['code' => '000000'])
            ->call('authenticate');

        Event::assertDispatchedTimes(TwoFactorCodeFailed::class, 1);
        Event::assertDispatched(TwoFactorCodeFailed::class, function (TwoFactorCodeFailed $event) use ($user): bool {
            return $event->user->is($user) && $event->context === 'challenge';
        });
    }

    #[Test]
    public function scopes_work_with_uuid_users(): void
    {
        Schema::dropIfExists('breezy_sessions');
        Schema::dropIfExists('users');
        $this->createUsersTable(uuid: true);
        $this->runBreezySessionsMigration('uuidMorphs');

        config(['auth.providers.users.model' => UuidUser::class]);

        $confirmed = UuidUser::query()->create([
            'name' => 'Confirmed',
            'email' => 'confirmed@example.com',
            'password' => bcrypt('password'),
        ]);
        $pending = UuidUser::query()->create([
            'name' => 'Pending',
            'email' => 'pending@example.com',
            'password' => bcrypt('password'),
        ]);

        $confirmed->enableTwoFactorAuthentication();
        $confirmed->confirmTwoFactorAuthentication();
        $pending->enableTwoFactorAuthentication();

        $this->assertTrue(UuidUser::query()->whereTwoFactorConfirmed()->whereKey($confirmed->id)->exists());
        $this->assertFalse(UuidUser::query()->whereTwoFactorConfirmed()->whereKey($pending->id)->exists());
        $this->assertTrue(UuidUser::query()->whereTwoFactorNotConfirmed()->whereKey($pending->id)->exists());
        $this->assertFalse(UuidUser::query()->whereTwoFactorNotConfirmed()->whereKey($confirmed->id)->exists());
    }

    protected function makeUser(string $email = 'user@example.com'): TestUser
    {
        return TestUser::query()->create([
            'name' => 'Test User',
            'email' => $email,
            'password' => bcrypt('password'),
        ]);
    }

    protected function runBreezySessionsMigration(string $morphType = 'morphs'): void
    {
        config(['breezy.morph_type' => $morphType]);

        $base = dirname(__DIR__, 2).'/database/migrations';
        foreach ([
            'create_breezy_sessions_table.php.stub',
            'alter_breezy_sessions_table.php.stub',
        ] as $stub) {
            (require $base.'/'.$stub)->up();
        }
    }
}
