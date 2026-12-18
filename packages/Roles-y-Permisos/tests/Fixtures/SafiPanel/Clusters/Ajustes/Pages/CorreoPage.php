<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Ajustes\Pages;

use CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Clusters\Ajustes\AjustesCluster;
use Filament\Pages\Page;

class CorreoPage extends Page
{
    protected static ?string $cluster = AjustesCluster::class;

    protected static ?string $navigationLabel = 'Correo';

    protected static ?string $slug = 'correo';
}
