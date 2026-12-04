<?php

namespace App\Filament\Resources\AsigCelulars;

use App\Enums\GrupoNavegacion;
use App\Filament\Resources\Activitylogs\RelationManagers\ActivitylogRelationManager;
use App\Filament\Resources\AsigCelulars\Pages\CreateAsigCelular;
use App\Filament\Resources\AsigCelulars\Pages\EditAsigCelular;
use App\Filament\Resources\AsigCelulars\Pages\ListAsigCelulars;
use App\Filament\Resources\AsigCelulars\Pages\ViewAsigCelular;
use App\Filament\Resources\AsigCelulars\Schemas\AsigCelularForm;
use App\Filament\Resources\AsigCelulars\Schemas\AsigCelularInfolist;
use App\Filament\Resources\AsigCelulars\Tables\AsigCelularsTable;
use App\Models\AsigCelular;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AsigCelularResource extends Resource
{
    protected static ?string $model = AsigCelular::class;

    protected static string|UnitEnum|null $navigationGroup = GrupoNavegacion::Celulares;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?string $navigationLabel = 'Asig. celular';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'asignación de celular';

    protected static ?string $pluralModelLabel = 'asignaciones de celular';

    public static function form(Schema $schema): Schema
    {
        return AsigCelularForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AsigCelularInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AsigCelularsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ActivitylogRelationManager::class,
        ];
    }

    /**
     * @return array<int, string>
     */
    /**
     * Título legible (no el uuid del celular): «Samsung A54 · IMEI … — Ana Pérez».
     */
    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if (! $record instanceof AsigCelular) {
            return null;
        }

        return trim(($record->celular?->etiqueta ?? 'Celular').' — '.($record->usuario?->name ?? ''), ' —');
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['celular.marca', 'celular.modelo', 'usuario.name'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAsigCelulars::route('/'),
            'create' => CreateAsigCelular::route('/create'),
            'view' => ViewAsigCelular::route('/{record}'),
            'edit' => EditAsigCelular::route('/{record}/edit'),
        ];
    }
}
