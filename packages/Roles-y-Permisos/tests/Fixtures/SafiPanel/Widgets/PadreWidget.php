<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Fixtures\SafiPanel\Widgets;

use CapitalSafi\Shield\Traits\HasWidgetShield;
use Filament\Widgets\Widget;

class PadreWidget extends Widget
{
    use HasWidgetShield;

    protected string $view = 'filament-widgets::widget';
}
