<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

abstract class ManageUserRelations extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @return array<class-string<RelationManager>>
     */
    abstract protected static function relationManagers(): array;

    protected function getAllRelationManagers(): array
    {
        return static::relationManagers();
    }

    /**
     * La sección solo aparece (y solo se puede abrir) si el usuario ve al menos una de sus tablas.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        if (! parent::canAccess($parameters)) {
            return false;
        }

        $record = $parameters['record'] ?? null;

        if (! $record instanceof User) {
            return true;
        }

        foreach (static::relationManagers() as $relationManager) {
            if ($relationManager::canViewForRecord($record, static::class)) {
                return true;
            }
        }

        return false;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getRelationManagersContentComponent(),
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        if (filled(static::$title)) {
            return static::$title;
        }

        return static::getNavigationLabel().' — '.$this->getRecordTitle();
    }

    /**
     * @param  array<string, mixed>  $urlParameters
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(array $urlParameters = []): array
    {
        $items = parent::getNavigationItems($urlParameters);

        $record = $urlParameters['record'] ?? null;

        if (! $record instanceof User) {
            return $items;
        }

        $count = static::relationshipCount($record);

        return array_map(
            fn (NavigationItem $item): NavigationItem => $item->badge(
                $count > 0 ? (string) $count : null,
                color: $count > 0 ? 'primary' : null,
            ),
            $items,
        );
    }

    /**
     * Cuenta solo las tablas que el usuario puede ver, para no revelar registros ocultos.
     */
    protected static function relationshipCount(User $record): int
    {
        $count = 0;

        foreach (static::relationManagers() as $relationManager) {
            if ($relationManager::canViewForRecord($record, static::class)) {
                $count += $record->{$relationManager::getRelationshipName()}()->count();
            }
        }

        return $count;
    }
}
