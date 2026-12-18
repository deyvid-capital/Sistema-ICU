<?php

namespace CapitalSafi\Breezy\Tests\Fixtures;

use CapitalSafi\Breezy\Livewire\MyProfileComponent;
use Illuminate\Contracts\View\View;

/**
 * Sección nueva de prueba (OBS-001): se registra con una clave propia.
 */
class ExtraProfileSection extends MyProfileComponent
{
    public static $sort = 99;

    public function render(): View
    {
        return view('filament-breezy::tests.extra-profile-section');
    }
}
