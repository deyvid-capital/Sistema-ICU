<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\Concerns\TablaHistorialAsignaciones;
use App\Filament\Resources\EntregaCelulars\EntregaCelularResource;
use App\Filament\Resources\Users\RelationManagers\Concerns\HasOwnerRecordCountBadge;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Historial de celulares del usuario (solo lectura).
 */
class AsignacionesCelularRelationManager extends RelationManager
{
    use HasOwnerRecordCountBadge;

    protected static string $relationship = 'asignacionesCelulares';

    protected static ?string $title = 'Celulares entregados';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return EntregaCelularResource::canViewAny();
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return TablaHistorialAsignaciones::configure($table, TablaHistorialAsignaciones::CELULAR, mostrarUsuario: false);
    }
}
