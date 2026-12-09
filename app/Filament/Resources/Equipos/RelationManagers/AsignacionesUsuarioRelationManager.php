<?php

namespace App\Filament\Resources\Equipos\RelationManagers;

use App\Filament\Resources\Concerns\TablaHistorialAsignaciones;
use App\Filament\Resources\EntregaEquipos\EntregaEquipoResource;
use App\Filament\Resources\Users\RelationManagers\Concerns\HasOwnerRecordCountBadge;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Historial de entregas y recepciones del equipo (solo lectura).
 */
class AsignacionesUsuarioRelationManager extends RelationManager
{
    use HasOwnerRecordCountBadge;

    protected static string $relationship = 'asignaciones';

    protected static ?string $title = 'Entregas y recepciones';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return EntregaEquipoResource::canViewAny();
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return TablaHistorialAsignaciones::configure($table, TablaHistorialAsignaciones::EQUIPO, mostrarDispositivo: false);
    }
}
