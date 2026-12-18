<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures;

class PluginProvidedPolicy
{
    public function viewAny(): bool
    {
        return true;
    }
}
