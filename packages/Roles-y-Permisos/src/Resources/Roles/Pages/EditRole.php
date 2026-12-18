<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Resources\Roles\Pages;

use CapitalSafi\Shield\Resources\Roles\Concerns\SyncsRolePermissions;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditRole extends EditRecord
{
    use SyncsRolePermissions;

    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->extractRolePermissions($data);
    }

    protected function afterSave(): void
    {
        $this->syncRolePermissions();
    }
}
