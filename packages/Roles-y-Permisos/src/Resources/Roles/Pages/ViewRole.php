<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Resources\Roles\Pages;

use CapitalSafi\Shield\Resources\Roles\RoleResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewRole extends ViewRecord
{
    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
