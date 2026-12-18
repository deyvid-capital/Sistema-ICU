<?php

namespace CapitalSafi\Breezy\Tests\Feature;

use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Livewire\PersonalInfo;
use CapitalSafi\Breezy\Pages\MyProfilePage;
use CapitalSafi\Breezy\Tests\Fixtures\CustomPersonalInfo;
use CapitalSafi\Breezy\Tests\Fixtures\ExtraProfileSection;
use CapitalSafi\Breezy\Tests\Fixtures\TestUser;
use CapitalSafi\Breezy\Tests\TestCase;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;

class LivewireComponentNameTest extends TestCase
{
    #[Test]
    public function subclass_without_get_name_registers_and_renders_under_personal_info_alias(): void
    {
        $this->createUsersTable();

        $user = TestUser::query()->create([
            'name' => 'Alias User',
            'email' => 'alias@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        $panel = Filament::getPanel('admin');
        $plugin = filament('filament-breezy');
        $this->assertInstanceOf(BreezyPlugin::class, $plugin);

        $plugin->myProfileComponents([
            'personal_info' => CustomPersonalInfo::class,
        ]);
        $plugin->boot($panel);

        $component = Livewire::test('personal_info')
            ->assertSuccessful()
            ->assertSet('user.id', $user->id);

        $this->assertSame(CustomPersonalInfo::class, $component->instance()::class);
        $this->assertInstanceOf(PersonalInfo::class, $component->instance());

        Livewire::test(MyProfilePage::class)
            ->assertSuccessful()
            ->assertSeeLivewire('personal_info');
    }

    #[Test]
    public function new_section_key_registers_without_get_name_override(): void
    {
        $this->createUsersTable();

        $user = TestUser::query()->create([
            'name' => 'Extra User',
            'email' => 'extra@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($user);

        $panel = Filament::getPanel('admin');
        $plugin = filament('filament-breezy');
        $this->assertInstanceOf(BreezyPlugin::class, $plugin);

        $plugin->myProfileComponents([
            'extra_section' => ExtraProfileSection::class,
        ]);
        $plugin->boot($panel);

        $component = Livewire::test('extra_section')
            ->assertSuccessful()
            ->assertSee('Sección extra de prueba');

        $this->assertSame(ExtraProfileSection::class, $component->instance()::class);

        Livewire::test(MyProfilePage::class)
            ->assertSuccessful()
            ->assertSeeLivewire('extra_section')
            ->assertSee('Sección extra de prueba');
    }
}
