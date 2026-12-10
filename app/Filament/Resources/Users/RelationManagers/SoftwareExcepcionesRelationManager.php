<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\SoftwareExcs\SoftwareExcResource;
use App\Filament\Resources\Users\RelationManagers\Concerns\HasOwnerRecordCountBadge;
use App\Models\User;
use App\Support\Seguridad\ProteccionSuperAdmin;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SoftwareExcepcionesRelationManager extends RelationManager
{
    use HasOwnerRecordCountBadge;

    protected static string $relationship = 'softwareExcepciones';

    protected static ?string $title = 'Excepciones de software';

    /**
     * La policy deja ver la lista a cualquier aprobador (para sus propias solicitudes),
     * pero aquí se verían todas las del usuario: en la ficha se exige el permiso.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ($user->can('ViewAny:SoftwareExc') || $user->hasRole(ProteccionSuperAdmin::nombreRol()));
    }

    public function form(Schema $schema): Schema
    {
        return SoftwareExcResource::form($schema);
    }

    public function table(Table $table): Table
    {
        return SoftwareExcResource::table($table)
            ->headerActions([
                CreateAction::make()
                    ->label('Nueva excepción')
                    ->successNotificationTitle('Excepción registrada correctamente'),
            ]);
    }
}
