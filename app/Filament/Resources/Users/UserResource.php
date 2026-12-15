<?php

namespace App\Filament\Resources\Users;

use App\Enums\GrupoNavegacion;
use App\Filament\Concerns\EtiquetasEnEspanol;
use App\Filament\Resources\Activitylogs\RelationManagers\ActivitylogRelationManager;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ManageUserAccesos;
use App\Filament\Resources\Users\Pages\ManageUserRecursos;
use App\Filament\Resources\Users\Pages\ManageUserSeguridad;
use App\Filament\Resources\Users\Pages\ManageUserSoftware;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Schemas\UserInfolist;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class UserResource extends Resource
{
    use EtiquetasEnEspanol;

    protected static ?string $model = User::class;

    protected static string|UnitEnum|null $navigationGroup = GrupoNavegacion::Personal;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Usuarios';

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'usuarios';

    protected static ?int $navigationSort = 1;

    protected static bool $isLazy = false;

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ActivitylogRelationManager::class,
        ];
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewUser::class,
            EditUser::class,
            ManageUserSeguridad::class,
            ManageUserSoftware::class,
            ManageUserAccesos::class,
            ManageUserRecursos::class,
        ]);
    }

    /**
     * @return array<int, string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'carnet', 'email', 'telefono'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
            'seguridad' => ManageUserSeguridad::route('/{record}/seguridad'),
            'software' => ManageUserSoftware::route('/{record}/software'),
            'accesos' => ManageUserAccesos::route('/{record}/accesos'),
            'recursos' => ManageUserRecursos::route('/{record}/recursos'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
