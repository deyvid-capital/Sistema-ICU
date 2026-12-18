<x-filament-panels::page.simple>
    <div class="fi-breezy-2fa-setup">
        <div class="fi-breezy-2fa-setup__card">
            <div class="fi-breezy-2fa-setup__brand">
                @if ($logo = $this->getBrandLogoUrl())
                    <img src="{{ $logo }}" alt="{{ $this->getBrandName() }}" class="fi-breezy-2fa-setup__logo" />
                @else
                    <span class="fi-breezy-2fa-setup__brand-name">{{ $this->getBrandName() }}</span>
                @endif
            </div>

            <div class="fi-breezy-2fa-setup__intro">
                <h1 class="fi-breezy-2fa-setup__title">{{ __('filament-breezy::default.setup_two_factor.heading') }}</h1>
                <p class="fi-breezy-2fa-setup__lead">
                    {{ __('filament-breezy::default.setup_two_factor.lead') }}
                </p>
            </div>

            @if ($step === 'install')
                @php($apps = $this->getAuthenticatorApps())
                <section class="fi-breezy-2fa-setup__step" aria-labelledby="breezy-paso-1">
                    <div class="fi-breezy-2fa-setup__step-badge">{{ __('filament-breezy::default.setup_two_factor.step', ['number' => 1]) }}</div>
                    <h2 id="breezy-paso-1" class="fi-breezy-2fa-setup__step-title">
                        {{ __('filament-breezy::default.setup_two_factor.install_title', ['app' => $apps[0]->name ?? '']) }}
                    </h2>
                    <p class="fi-breezy-2fa-setup__step-text">
                        {{ __('filament-breezy::default.setup_two_factor.install_text') }}
                    </p>

                    @foreach ($apps as $app)
                        <div class="fi-breezy-2fa-setup__auth-brand">
                            <p class="fi-breezy-2fa-setup__app-name">{{ $app->name }}</p>
                            <div class="fi-breezy-2fa-setup__stores">
                                @if ($app->appStoreUrl)
                                    <a href="{{ $app->appStoreUrl }}" target="_blank" rel="noopener noreferrer" class="fi-breezy-2fa-setup__store-link">
                                        {{ __('filament-breezy::default.setup_two_factor.app_store') }}
                                    </a>
                                @endif
                                @if ($app->playStoreUrl)
                                    <a href="{{ $app->playStoreUrl }}" target="_blank" rel="noopener noreferrer" class="fi-breezy-2fa-setup__store-link">
                                        {{ __('filament-breezy::default.setup_two_factor.play_store') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    <div class="fi-breezy-2fa-setup__actions">
                        <x-filament::button wire:click="empezar" color="primary" size="lg" class="w-full sm:w-auto">
                            {{ __('filament-breezy::default.setup_two_factor.continue') }}
                        </x-filament::button>
                    </div>
                </section>
            @elseif ($step === 'setup')
                @php($appName = $this->getAuthenticatorApps()[0]->name ?? __('filament-breezy::default.setup_two_factor.authenticator_fallback'))
                <section class="fi-breezy-2fa-setup__step" aria-labelledby="breezy-paso-2">
                    <div class="fi-breezy-2fa-setup__step-badge">{{ __('filament-breezy::default.setup_two_factor.step', ['number' => 2]) }}</div>
                    <h2 id="breezy-paso-2" class="fi-breezy-2fa-setup__step-title">
                        {{ __('filament-breezy::default.setup_two_factor.scan_title') }}
                    </h2>
                    <p class="fi-breezy-2fa-setup__step-text">
                        {{ __('filament-breezy::default.setup_two_factor.scan_text', ['app' => $appName]) }}
                    </p>

                    <div class="fi-breezy-2fa-setup__qr-row">
                        <div class="fi-breezy-2fa-setup__qr">
                            {!! $this->getTwoFactorQrCode() !!}
                        </div>
                        <div class="fi-breezy-2fa-setup__secret">
                            <p class="fi-breezy-2fa-setup__secret-label">{{ __('filament-breezy::default.profile.2fa.setup_key') }}</p>
                            <code class="fi-breezy-2fa-setup__secret-value">{{ $this->two_factor_secret }}</code>
                        </div>
                    </div>

                    <div class="fi-breezy-2fa-setup__step-badge fi-breezy-2fa-setup__step-badge--next">
                        {{ __('filament-breezy::default.setup_two_factor.step', ['number' => 3]) }}
                    </div>
                    <h2 class="fi-breezy-2fa-setup__step-title">{{ __('filament-breezy::default.setup_two_factor.code_title') }}</h2>
                    <p class="fi-breezy-2fa-setup__step-text">
                        {{ __('filament-breezy::default.setup_two_factor.code_text') }}
                    </p>

                    <form wire:submit="confirmar" class="fi-breezy-2fa-setup__form space-y-4">
                        {{ $this->form }}

                        <div class="fi-breezy-2fa-setup__actions">
                            <x-filament::button type="submit" color="primary" size="sm" class="w-full sm:w-auto">
                                {{ __('filament-breezy::default.setup_two_factor.verify') }}
                            </x-filament::button>
                        </div>
                    </form>
                </section>
            @endif

            <div class="fi-breezy-2fa-setup__footer">
                <form method="post" action="{{ filament()->getLogoutUrl() }}">
                    @csrf
                    <button type="submit" class="fi-breezy-2fa-setup__logout">
                        {{ __('filament-breezy::default.setup_two_factor.logout') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page.simple>
