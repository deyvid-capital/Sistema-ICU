<?php

namespace CapitalSafi\Breezy\Tests\Feature;

use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Livewire\PersonalInfo;
use CapitalSafi\Breezy\Livewire\UpdatePassword;
use CapitalSafi\Breezy\Pages\MyProfilePage;
use CapitalSafi\Breezy\Tests\Fixtures\TestUser;
use CapitalSafi\Breezy\Tests\TestCase;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

class MyProfileConfigurationTest extends TestCase
{
    protected TestUser $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createUsersTable();

        $this->user = TestUser::query()->create([
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'password' => Hash::make('Secreta123'),
        ]);

        $this->actingAs($this->user);
    }

    #[Test]
    public function read_only_field_is_shown_disabled_and_never_saved_even_if_the_client_sends_it(): void
    {
        BreezyPlugin::get()->personalInfo(
            fields: [
                TextInput::make('name')->required(),
                TextInput::make('email'),
            ],
            readOnly: ['email'],
        );

        Livewire::test(PersonalInfo::class)
            ->assertFormFieldIsDisabled('email')
            ->set('data.name', 'Ana María Pérez')
            ->set('data.email', 'atacante@example.com')
            ->call('submit')
            ->assertHasNoFormErrors();

        $this->user->refresh();
        $this->assertSame('Ana María Pérez', $this->user->name);
        $this->assertSame('ana@example.com', $this->user->email);
    }

    #[Test]
    public function save_using_receives_only_editable_data_and_replaces_the_default_update(): void
    {
        $received = null;

        BreezyPlugin::get()->personalInfo(
            fields: fn (TestUser $user): array => [
                TextInput::make('name'),
                TextInput::make('email'),
            ],
            readOnly: ['email'],
            saveUsing: function (TestUser $user, array $data) use (&$received): void {
                $received = $data;
                $user->update(['name' => mb_strtoupper($data['name'])]);
            },
        );

        Livewire::test(PersonalInfo::class)
            ->set('data.name', 'ana')
            ->call('submit')
            ->assertHasNoFormErrors()
            ->assertSet('data.name', 'ANA');

        $this->assertSame(['name' => 'ana'], $received);
        $this->assertSame('ANA', $this->user->fresh()->name);
    }

    #[Test]
    public function after_change_runs_with_the_passwords_and_the_new_hash(): void
    {
        $received = null;

        BreezyPlugin::get()->password(
            requiresCurrent: true,
            afterChange: function (TestUser $user, string $currentPassword, string $newPassword, string $newHash) use (&$received): void {
                $received = compact('currentPassword', 'newPassword', 'newHash');
            },
        );

        Livewire::test(UpdatePassword::class)
            ->set('data.current_password', 'Secreta123')
            ->set('data.new_password', 'NuevaClave456')
            ->set('data.new_password_confirmation', 'NuevaClave456')
            ->call('submit')
            ->assertHasNoFormErrors();

        $this->assertSame('Secreta123', $received['currentPassword']);
        $this->assertSame('NuevaClave456', $received['newPassword']);
        $this->assertSame($received['newHash'], $this->user->fresh()->password);
        $this->assertTrue(Hash::check('NuevaClave456', $this->user->fresh()->password));
    }

    #[Test]
    public function failing_after_change_keeps_the_previous_password(): void
    {
        BreezyPlugin::get()->password(
            requiresCurrent: true,
            afterChange: function (): void {
                throw new RuntimeException('No se pudo volver a cifrar el certificado.');
            },
        );

        try {
            Livewire::test(UpdatePassword::class)
                ->set('data.current_password', 'Secreta123')
                ->set('data.new_password', 'NuevaClave456')
                ->set('data.new_password_confirmation', 'NuevaClave456')
                ->call('submit');

            $this->fail('Se esperaba la excepción de afterChange.');
        } catch (RuntimeException $exception) {
            $this->assertSame('No se pudo volver a cifrar el certificado.', $exception->getMessage());
        }

        $this->assertTrue(Hash::check('Secreta123', $this->user->fresh()->password));
    }

    #[Test]
    public function password_fields_are_revealable_by_default_and_can_be_turned_off(): void
    {
        Livewire::test(UpdatePassword::class)
            ->assertFormFieldExists('new_password', fn (TextInput $field): bool => $field->isPasswordRevealable());

        BreezyPlugin::get()->password(revealable: false);

        Livewire::test(UpdatePassword::class)
            ->assertFormFieldExists('new_password', fn (TextInput $field): bool => ! $field->isPasswordRevealable());
    }

    #[Test]
    public function section_headings_are_configurable(): void
    {
        BreezyPlugin::get()
            ->personalInfo(heading: 'Mis datos', description: 'Correo y carnet no se editan aquí.')
            ->password(heading: 'Clave', description: 'Mínimo 8 caracteres.');

        Livewire::test(PersonalInfo::class)->assertSee('Mis datos')->assertSee('Correo y carnet no se editan aquí.');
        Livewire::test(UpdatePassword::class)->assertSee('Clave')->assertSee('Mínimo 8 caracteres.');
    }

    #[Test]
    public function my_profile_sections_choose_which_sections_show_and_their_order(): void
    {
        $plugin = BreezyPlugin::get()->myProfileSections(['update_password', 'personal_info']);
        $plugin->boot(filament()->getPanel('admin'));

        $this->assertSame(
            ['update_password', 'personal_info'],
            array_keys($plugin->getRegisteredMyProfileComponents()),
        );

        $plugin->myProfileSections(['personal_info']);

        Livewire::test(MyProfilePage::class)
            ->assertSeeLivewire('personal_info')
            ->assertDontSeeLivewire('update_password');
    }

    #[Test]
    public function options_not_passed_keep_their_value_when_chaining_on_a_preset(): void
    {
        $plugin = BreezyPlugin::get()
            ->twoFactor(recoveryCodes: false, canDisable: fn (): bool => false)
            ->twoFactor(required: true);

        $this->assertFalse($plugin->hasRecoveryCodes($this->user));
        $this->assertFalse($plugin->canDisableTwoFactor($this->user));
        $this->assertTrue($plugin->isTwoFactorRequired($this->user));

        $plugin->password(heading: 'Clave')->password(requiresCurrent: false);
        $this->assertSame('Clave', $plugin->getPasswordHeading());
        $this->assertFalse($plugin->getPasswordUpdateRequiresCurrent());
    }
}
