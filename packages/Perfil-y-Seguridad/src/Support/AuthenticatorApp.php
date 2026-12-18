<?php

namespace CapitalSafi\Breezy\Support;

/**
 * App autenticadora mostrada en el asistente de configuración 2FA.
 * Sin insignias de tienda embebidas (OBS-005): enlaces de texto; logo opcional.
 */
final class AuthenticatorApp
{
    public function __construct(
        public string $name,
        public ?string $logoUrl = null,
        public ?string $appStoreUrl = null,
        public ?string $playStoreUrl = null,
    ) {}

    public static function microsoft(): self
    {
        return new self(
            name: 'Microsoft Authenticator',
            logoUrl: null,
            appStoreUrl: 'https://apps.apple.com/app/microsoft-authenticator/id983156458',
            playStoreUrl: 'https://play.google.com/store/apps/details?id=com.azure.authenticator',
        );
    }

    public static function google(): self
    {
        return new self(
            name: 'Google Authenticator',
            logoUrl: null,
            appStoreUrl: 'https://apps.apple.com/app/google-authenticator/id388497605',
            playStoreUrl: 'https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2',
        );
    }
}
