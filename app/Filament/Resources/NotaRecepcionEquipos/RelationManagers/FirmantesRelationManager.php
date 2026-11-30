<?php

namespace App\Filament\Resources\NotaRecepcionEquipos\RelationManagers;

use App\Filament\Resources\Concerns\GestionaFirmantesDelDocumento;
use App\Filament\Resources\Users\RelationManagers\Concerns\HasOwnerRecordCountBadge;
use Filament\Resources\RelationManagers\RelationManager;

class FirmantesRelationManager extends RelationManager
{
    use GestionaFirmantesDelDocumento;
    use HasOwnerRecordCountBadge;

    protected static string $relationship = 'firmantes';

    protected static ?string $title = 'Firmantes';
}
