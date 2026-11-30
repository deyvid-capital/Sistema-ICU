<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Cómo se autentica ICU ante Entra ID para leer Microsoft Graph.
 */
enum ModoCredencialGraph: string implements HasLabel
{
    case Certificado = 'certificado';
    case Secreto = 'secreto';

    public function getLabel(): string
    {
        return match ($this) {
            self::Certificado => 'Certificado (recomendado)',
            self::Secreto => 'Client secret',
        };
    }
}
