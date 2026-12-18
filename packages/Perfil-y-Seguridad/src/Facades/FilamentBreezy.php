<?php

namespace CapitalSafi\Breezy\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \CapitalSafi\Breezy\FilamentBreezy
 */
class FilamentBreezy extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \CapitalSafi\Breezy\FilamentBreezy::class;
    }
}
