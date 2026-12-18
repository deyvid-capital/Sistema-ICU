<?php

namespace CapitalSafi\Apariencia\Enums;

use Filament\Support\Contracts\HasLabel;

enum LogoPlate: string implements HasLabel
{
    case Auto = 'auto';
    case Always = 'always';
    case Never = 'never';

    public function getLabel(): string
    {
        return match ($this) {
            self::Auto => __('Automatic'),
            self::Always => __('Always'),
            self::Never => __('Never'),
        };
    }
}
