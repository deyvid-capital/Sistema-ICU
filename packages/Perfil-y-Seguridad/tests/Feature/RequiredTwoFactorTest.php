<?php

namespace CapitalSafi\Breezy\Tests\Feature;

use CapitalSafi\Breezy\BreezyPlugin;
use CapitalSafi\Breezy\Events\TwoFactorCodeFailed;
use CapitalSafi\Breezy\Middleware\RequireTwoFactorSetup;
use CapitalSafi\Breezy\Pages\SetupTwoFactorPage;
use CapitalSafi\Breezy\Support\AuthenticatorApp;
use CapitalSafi\Breezy\Tests\Fixtures\TestUser;
use CapitalSafi\Breezy\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\PanelRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;

class RequiredTwoFactorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createUsersTable();
        $this->runBreezySessionsMigration();

        $plugin = filament('filament-breezy');
        $this->assertInstanceOf(BreezyPlugin::class, $plugin);
        $plugin->twoFactor(
            recoveryCodes: false,
            required: fn (TestUser $user): bool => (bool) $user->requiere_2fa,
            setupWizard: true,
            authenticatorApps: [AuthenticatorApp::microsoft()],
        );

        Route::middleware(Filament::getPanel('admin')->getMiddleware())
            ->prefix('admin')
            ->name('filament.admin.')
            ->group(function (): void {
                Route::get('/configurar-2fa', SetupTwoFactorPage::class)->name('auth.setup-two-factor');
            });
    }

    #[Test]
    public function middleware_redirects_required_user_without_confirmed_2fa(): void
    {
        $user = $this->makeRequiredUser();
        $this->actingAs($user);

        $response = $this->runRequireMiddleware(Request::create('/admin', 'GET'));

        $this->assertTrue($response->isRedirect());
        $this->assertSame(route('filament.admin.auth.setup-two-factor'), $response->headers->get('Location'));
        $this->assertSame(route('filament.admin.auth.setup-two-factor'), SetupTwoFactorPage::getUrl(panel: 'admin'));
    }

    #[Test]
    public function middleware_blocks_my_profile_while_setup_pending(): void
    {
        $user = $this->makeRequiredUser();
        $this->actingAs($user);

        $response = $this->runRequireMiddleware(Request::create('/admin/mi-perfil', 'GET'));

        $this->assertTrue($response->isRedirect());
        $this->assertSame(route('filament.admin.auth.setup-two-factor'), $response->headers->get('Location'));
    }

    #[Test]
    public function middleware_allows_setup_page_and_non_required_users(): void
    {
        $required = $this->makeRequiredUser();
        $this->actingAs($required);

        $setupRequest = Request::create('/admin/configurar-2fa', 'GET');
        $setupRequest->setRouteResolver(function () {
            $route = new \Illuminate\Routing\Route(['GET'], '/admin/configurar-2fa', fn () => null);
            $route->name('filament.admin.auth.setup-two-factor');

            return $route;
        });

        $response = $this->runRequireMiddleware($setupRequest);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ok', $response->getContent());

        $libre = TestUser::query()->create([
            'name' => 'Libre',
            'email' => 'libre@example.com',
            'password' => bcrypt('password'),
            'requiere_2fa' => false,
        ]);
        $this->actingAs($libre);

        $response = $this->runRequireMiddleware(Request::create('/admin', 'GET'));
        $this->assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function setup_page_shows_authenticator_and_logout(): void
    {
        $user = $this->makeRequiredUser();
        $this->actingAs($user);

        Livewire::test(SetupTwoFactorPage::class)
            ->assertSuccessful()
            ->assertSee(__('filament-breezy::default.setup_two_factor.heading'))
            ->assertSee('Microsoft Authenticator')
            ->assertSee(__('filament-breezy::default.setup_two_factor.continue'))
            ->assertSee(__('filament-breezy::default.setup_two_factor.logout'));
    }

    #[Test]
    public function after_confirm_middleware_allows_panel(): void
    {
        $user = $this->makeRequiredUser();
        $this->actingAs($user);

        Livewire::test(SetupTwoFactorPage::class)
            ->assertSet('step', 'install')
            ->call('empezar')
            ->assertSet('step', 'setup');

        $user->refresh();
        $code = BreezyPlugin::get()->getEngine()->getCurrentOtp($user->breezySession->two_factor_secret);

        Livewire::test(SetupTwoFactorPage::class)
            ->set('step', 'setup')
            ->fillForm(['code' => $code])
            ->call('confirmar')
            ->assertRedirect();

        $this->assertTrue($user->fresh()->hasConfirmedTwoFactor());

        $this->actingAs($user->fresh());
        $response = $this->runRequireMiddleware(Request::create('/admin', 'GET'));
        $this->assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function empty_authenticator_apps_skips_install_step(): void
    {
        filament('filament-breezy')->twoFactor(
            recoveryCodes: false,
            required: true,
            authenticatorApps: [],
        );

        $user = $this->makeRequiredUser();
        $this->actingAs($user);

        Livewire::test(SetupTwoFactorPage::class)
            ->assertSet('step', 'setup')
            ->assertSee(__('filament-breezy::default.setup_two_factor.scan_title'));
    }

    #[Test]
    public function bad_setup_code_fires_single_failed_event(): void
    {
        Event::fake([TwoFactorCodeFailed::class]);

        $user = $this->makeRequiredUser();
        $this->actingAs($user);
        $user->enableTwoFactorAuthentication();

        Livewire::test(SetupTwoFactorPage::class)
            ->set('step', 'setup')
            ->fillForm(['code' => '000000'])
            ->call('confirmar');

        Event::assertDispatchedTimes(TwoFactorCodeFailed::class, 1);
        Event::assertDispatched(
            TwoFactorCodeFailed::class,
            fn (TwoFactorCodeFailed $event): bool => $event->context === 'setup'
        );
    }

    #[Test]
    public function without_setup_wizard_redirects_to_my_profile_instead_of_failing(): void
    {
        BreezyPlugin::get()->twoFactor(
            recoveryCodes: false,
            required: true,
            setupWizard: false,
        );

        Route::middleware(Filament::getPanel('admin')->getMiddleware())
            ->prefix('admin')
            ->name('filament.admin.pages.')
            ->group(function (): void {
                Route::get('/'.BreezyPlugin::get()->slug(), fn () => 'perfil')->name(BreezyPlugin::get()->slug());
            });
        Route::getRoutes()->refreshNameLookups();

        $this->actingAs($this->makeRequiredUser());

        $profileRoute = 'filament.admin.pages.'.BreezyPlugin::get()->slug();

        $response = $this->runRequireMiddleware(Request::create('/admin', 'GET'));
        $this->assertTrue($response->isRedirect());
        $this->assertSame(route($profileRoute), $response->headers->get('Location'));

        $profileRequest = Request::create(route($profileRoute), 'GET');
        $profileRequest->setRouteResolver(fn () => Route::getRoutes()->getByName($profileRoute));
        $this->assertSame('ok', $this->runRequireMiddleware($profileRequest)->getContent());
    }

    #[Test]
    public function a_panel_without_breezy_can_require_the_setup_of_another_panel(): void
    {
        // El facade difiere el registro hasta resolver el registro de paneles, que ya está resuelto.
        app(PanelRegistry::class)->register(Panel::make()->id('docs')->path('docs'));

        $user = $this->makeRequiredUser();
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('docs'));

        $middleware = new RequireTwoFactorSetup;
        $pass = fn (): Response => response('ok');

        // Sin indicar panel, en un panel sin Breezy no hace nada.
        $this->assertSame('ok', $middleware->handle(Request::create('/docs', 'GET'), $pass)->getContent());

        // Con ':admin', manda al asistente del panel principal.
        $response = $middleware->handle(Request::create('/docs', 'GET'), $pass, 'admin');
        $this->assertTrue($response->isRedirect());
        $this->assertSame(route('filament.admin.auth.setup-two-factor'), $response->headers->get('Location'));

        // Confirmado en admin: la guía deja pasar, aunque el panel actual no tenga Breezy.
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $user->enableTwoFactorAuthentication();
        $user->confirmTwoFactorAuthentication();
        Filament::setCurrentPanel(Filament::getPanel('docs'));

        $this->assertSame('ok', $middleware->handle(Request::create('/docs', 'GET'), $pass, 'admin')->getContent());
        $this->assertTrue($user->fresh()->hasConfirmedTwoFactor(), 'En un panel sin Breezy, el scope usa el panel por defecto.');
    }

    #[Test]
    public function middleware_uses_current_panel_id_not_hardcoded_admin(): void
    {
        $middleware = new RequireTwoFactorSetup;
        $method = new \ReflectionMethod($middleware, 'isAllowedRoute');
        $method->setAccessible(true);

        $request = Request::create('/ops/configurar-2fa', 'GET');
        $request->setRouteResolver(function () {
            $route = new \Illuminate\Routing\Route(['GET'], '/ops/configurar-2fa', fn () => null);
            $route->name('filament.ops.auth.setup-two-factor');

            return $route;
        });

        $this->assertTrue($method->invoke($middleware, $request, 'ops'));
        $this->assertFalse($method->invoke($middleware, $request, 'admin'));
    }

    protected function runRequireMiddleware(Request $request): Response
    {
        return (new RequireTwoFactorSetup)->handle(
            $request,
            fn (): Response => response('ok')
        );
    }

    protected function makeRequiredUser(): TestUser
    {
        return TestUser::query()->create([
            'name' => 'Required',
            'email' => 'required-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'requiere_2fa' => true,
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
