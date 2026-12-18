<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Resources\Roles\Pages;

use CapitalSafi\Shield\Resources\Roles\Concerns\SyncsRolePermissions;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateRole extends CreateRecord
{
    use SyncsRolePermissions;

    protected static string $resource = RoleResource::class;

    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->extractRolePermissions($data);
    }

    protected function afterCreate(): void
    {
        $this->syncRolePermissions();
    }
}
