<?php

declare(strict_types=1);

namespace CapitalSafi\Shield;

use CapitalSafi\Shield\Commands\GenerateCommand;
use CapitalSafi\Shield\Commands\InstallCommand;
use CapitalSafi\Shield\Commands\PublishCommand;
use CapitalSafi\Shield\Commands\SeederCommand;
use CapitalSafi\Shield\Commands\SetupCommand;
use CapitalSafi\Shield\Commands\SuperAdminCommand;
use CapitalSafi\Shield\Commands\TranslationCommand;
use CapitalSafi\Shield\Concerns\HasAboutCommand;
use CapitalSafi\Shield\Support\PermissionCatalog;
use CapitalSafi\Shield\Support\PermissionSnapshot;
use CapitalSafi\Shield\Support\Utils;
use Filament\Facades\Filament;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentShieldServiceProvider extends PackageServiceProvider
{
    use HasAboutCommand;

    public static string $name = 'filament-shield';

    public static string $viewNamespace = 'filament-shield';

    /** {@inheritDoc} */
    public function configurePackage(Package $package): void
    {
        /**
         * @var Package $package
         */
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasTranslations()
            ->hasCommands($this->getCommands());
    }

    public function packageRegistered(): void
    {
        parent::packageRegistered();

        // Módulo interno: este provider se registra después de los paquetes de
        // vendor (antes iba delante de filament/*). El panel admin lee estas
        // traducciones al construirse, antes del boot de este provider, y el
        // traductor guardaría el grupo vacío. Se registran ya en el register.
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filament-shield');

        $this->app->scoped('filament-shield', fn (): FilamentShield => new FilamentShield);

        // Un catálogo por request: el formulario de roles lo consulta cientos de veces.
        $this->app->scoped(PermissionCatalog::class);
    }

    public function packageBooted(): void
    {
        parent::packageBooted();

        $this->initAboutCommand();

        // Cuando Spatie olvida su caché (se editó un rol o un permiso), los
        // permisos ya leídos por HasFastPermissionChecks se vuelven a leer.
        Event::listen(KeyForgotten::class, function (KeyForgotten $event): void {
            if ($event->key === config('permission.cache.key')) {
                PermissionSnapshot::invalidateAll();
            }
        });

        if (Utils::isSuperAdminDefinedViaGate()) {
            Gate::{Utils::getSuperAdminGateInterceptionStatus()}(fn (object $user, string $ability): ?bool => match (Utils::getSuperAdminGateInterceptionStatus()) {
                'before' => $user->hasRole(Utils::getSuperAdminName()) ? true : null,
                'after' => $user->hasRole(Utils::getSuperAdminName()),
                default => false
            });
        }

        if (Utils::isRolePolicyRegistered()) {
            Gate::policy(Utils::getRoleModel(), Utils::getRolePolicyPath());
        }

        Filament::serving(function (): void {
            $this->app->make('filament-shield')->registerEnforcedPolicies();
        });
    }

    /**
     * @return array<class-string>
     */
    protected function getCommands(): array
    {
        return [
            GenerateCommand::class,
            InstallCommand::class,
            PublishCommand::class,
            SeederCommand::class,
            SetupCommand::class,
            SuperAdminCommand::class,
            TranslationCommand::class,
        ];
    }
}
