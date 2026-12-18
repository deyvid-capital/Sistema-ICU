<?php

namespace CapitalSafi\Breezy\Tests\Feature;

use CapitalSafi\Breezy\Events\SessionsTerminated;
use CapitalSafi\Breezy\Events\TwoFactorDisabled;
use CapitalSafi\Breezy\Filament\Schemas\ActiveSessionsEntry;
use CapitalSafi\Breezy\Filament\Schemas\TwoFactorStatusEntry;
use CapitalSafi\Breezy\Models\BreezySession;
use CapitalSafi\Breezy\Support\UserSessions;
use CapitalSafi\Breezy\Tests\Fixtures\TestUser;
use CapitalSafi\Breezy\Tests\Fixtures\UserSecurityComponent;
use CapitalSafi\Breezy\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;

class AdminPiecesTest extends TestCase
{
    protected TestUser $admin;

    protected TestUser $target;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createUsersTable();
        $this->createBreezySessionsTable();

        config(['session.driver' => 'database', 'session.table' => 'sessions']);
        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        $this->admin = TestUser::query()->create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => bcrypt('password')]);
        $this->target = TestUser::query()->create(['name' => 'Objetivo', 'email' => 'objetivo@example.com', 'password' => bcrypt('password')]);

        UserSecurityComponent::$authorizeUsing = null;
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        UserSecurityComponent::$authorizeUsing = null;

        parent::tearDown();
    }

    #[Test]
    public function reset_two_factor_removes_it_in_every_panel_and_reports_the_actor(): void
    {
        $this->giveTwoFactor($this->target, 'admin');
        $this->giveTwoFactor($this->target, 'otro');
        $this->giveTwoFactor($this->admin, 'admin');
        Event::fake([TwoFactorDisabled::class]);

        Livewire::test(UserSecurityComponent::class, ['targetId' => $this->target->id])
            ->assertActionVisible('resetTwoFactor')
            ->callAction('resetTwoFactor')
            ->assertNotified();

        $this->assertSame(0, BreezySession::withoutGlobalScopes()->where('authenticatable_id', $this->target->id)->count());
        $this->assertSame(1, BreezySession::withoutGlobalScopes()->where('authenticatable_id', $this->admin->id)->count());

        Event::assertDispatchedTimes(TwoFactorDisabled::class, 1);
        Event::assertDispatched(TwoFactorDisabled::class, fn (TwoFactorDisabled $event): bool => $event->user->is($this->target) && $event->actor?->is($this->admin));
    }

    #[Test]
    public function reset_two_factor_is_hidden_without_two_factor_and_blocked_without_authorization(): void
    {
        Livewire::test(UserSecurityComponent::class, ['targetId' => $this->target->id])
            ->assertActionHidden('resetTwoFactor');

        $this->giveTwoFactor($this->target, 'admin');
        UserSecurityComponent::$authorizeUsing = fn (): bool => false;

        // Un cliente que la llama directamente, aunque esté oculta.
        Livewire::test(UserSecurityComponent::class, ['targetId' => $this->target->id])
            ->assertActionHidden('resetTwoFactor')
            ->call('mountAction', 'resetTwoFactor')
            ->call('callMountedAction');

        $this->assertSame(1, BreezySession::withoutGlobalScopes()->where('authenticatable_id', $this->target->id)->count());
    }

    #[Test]
    public function terminate_sessions_closes_only_that_user_sessions_and_reports_the_count(): void
    {
        $this->addSession('a', $this->target->id);
        $this->addSession('b', $this->target->id);
        $this->addSession('c', $this->admin->id);
        Event::fake([SessionsTerminated::class]);

        Livewire::test(UserSecurityComponent::class, ['targetId' => $this->target->id])
            ->assertActionVisible('terminateSessions')
            ->callAction('terminateSessions')
            ->assertNotified();

        $this->assertSame(0, DB::table('sessions')->where('user_id', $this->target->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $this->admin->id)->count());
        Event::assertDispatched(SessionsTerminated::class, fn (SessionsTerminated $event): bool => $event->count === 2 && $event->actor?->is($this->admin));
    }

    #[Test]
    public function terminate_sessions_is_blocked_without_authorization(): void
    {
        $this->addSession('a', $this->target->id);
        UserSecurityComponent::$authorizeUsing = fn (): bool => false;

        Livewire::test(UserSecurityComponent::class, ['targetId' => $this->target->id])
            ->assertActionHidden('terminateSessions')
            ->call('mountAction', 'terminateSessions')
            ->call('callMountedAction');

        $this->assertSame(1, DB::table('sessions')->where('user_id', $this->target->id)->count());
    }

    #[Test]
    public function user_sessions_with_another_driver_list_nothing_and_close_nothing(): void
    {
        $this->addSession('a', $this->target->id);
        config(['session.driver' => 'array']);

        $this->assertTrue(UserSessions::for($this->target)->active()->isEmpty());
        $this->assertFalse(UserSessions::for($this->target)->hasActive());
        $this->assertSame(0, UserSessions::for($this->target)->terminate());
        $this->assertSame(1, DB::table('sessions')->count());
    }

    #[Test]
    public function active_sessions_entry_escapes_session_data(): void
    {
        $this->addSession('a', $this->target->id, ip: '<script>alert(1)</script>');

        app()->setLocale('es');

        $html = (string) ActiveSessionsEntry::renderList(UserSessions::for($this->target)->active());

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertSame('El usuario no tiene sesiones activas.', ActiveSessionsEntry::renderList(collect()));
    }

    #[Test]
    public function two_factor_status_entry_describes_each_state(): void
    {
        app()->setLocale('es');

        $this->assertSame('No configurada.', TwoFactorStatusEntry::describe($this->target));

        $this->target->enableTwoFactorAuthentication();
        $this->assertSame('Iniciada pero sin confirmar.', TwoFactorStatusEntry::describe($this->target->fresh()));

        $this->target->confirmTwoFactorAuthentication();
        $this->assertSame('Activa y confirmada.', TwoFactorStatusEntry::describe($this->target->fresh()));
    }

    protected function giveTwoFactor(TestUser $user, string $panelId): void
    {
        $session = new BreezySession;
        $session->authenticatable()->associate($user);
        $session->panel_id = $panelId;
        $session->two_factor_secret = 'secreto';
        $session->two_factor_confirmed_at = now();
        $session->save();
    }

    protected function addSession(string $id, int $userId, string $ip = '127.0.0.1'): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => $ip,
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);
    }
}
