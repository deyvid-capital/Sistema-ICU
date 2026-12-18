<?php

namespace CapitalSafi\Breezy\Tests\Feature;

use CapitalSafi\Breezy\Livewire\PersonalInfo;
use CapitalSafi\Breezy\Tests\Fixtures\TestUser;
use CapitalSafi\Breezy\Tests\TestCase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;

class PersonalInfoTest extends TestCase
{
    protected TestUser $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createUsersTable();

        $this->user = TestUser::query()->create([
            'name' => 'Original Name',
            'email' => 'original@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($this->user);
    }

    #[Test]
    public function does_not_require_current_password_when_only_name_changes(): void
    {
        Livewire::test(PersonalInfo::class)
            ->fillForm(['name' => 'New Name', 'email' => 'original@example.com'])
            ->call('submit')
            ->assertHasNoFormErrors();

        $this->assertSame('New Name', $this->user->refresh()->name);
    }

    #[Test]
    public function rejects_email_change_without_current_password(): void
    {
        Livewire::test(PersonalInfo::class)
            ->fillForm(['name' => 'Original Name', 'email' => 'attacker@example.com'])
            ->call('submit')
            ->assertHasFormErrors(['current_password' => 'required']);

        $this->assertSame('original@example.com', $this->user->refresh()->email);
    }

    #[Test]
    public function rejects_email_change_with_incorrect_current_password(): void
    {
        Livewire::test(PersonalInfo::class)
            ->fillForm([
                'name' => 'Original Name',
                'email' => 'attacker@example.com',
                'current_password' => 'not-the-password',
            ])
            ->call('submit')
            ->assertHasFormErrors(['current_password']);

        $this->assertSame('original@example.com', $this->user->refresh()->email);
    }

    #[Test]
    public function allows_email_change_with_correct_current_password(): void
    {
        Livewire::test(PersonalInfo::class)
            ->fillForm([
                'name' => 'Original Name',
                'email' => 'new@example.com',
                'current_password' => 'password',
            ])
            ->call('submit')
            ->assertHasNoFormErrors();

        $this->assertSame('new@example.com', $this->user->refresh()->email);
    }
}
