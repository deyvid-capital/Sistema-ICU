<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\Concerns\HasRegistroInfolistSection;
use App\Filament\Resources\Users\RelationManagers\Concerns\HasOwnerRecordCountBadge;
use App\Models\AzureAd;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Cuenta de Azure AD del usuario. Se gestiona solo desde la ficha del usuario
 * (ya no hay resource en el cluster de Accesos). Cada usuario tiene una cuenta.
 */
class AzureAdRelationManager extends RelationManager
{
    use HasOwnerRecordCountBadge;
    use HasRegistroInfolistSection;

    protected static string $relationship = 'azureAd';

    protected static ?string $title = 'Azure AD';

    /**
     * @var array<string, string>
     */
    private const SINCRONIZACIONES = [
        'Nube' => 'Nube',
        'Local / Nube' => 'Local / Nube',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cuenta Azure AD')
                    ->description('Datos de sincronización y autenticación del usuario en Azure Active Directory.')
                    ->icon(Heroicon::OutlinedCloud)
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('iniciales')
                                    ->label('Iniciales')
                                    ->placeholder('Ej. JPP')
                                    ->maxLength(10)
                                    ->required()
                                    ->unique(
                                        table: 'cuentas_azure_ad',
                                        column: 'iniciales',
                                        ignoreRecord: true,
                                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->whereNull('deleted_at'),
                                    )
                                    ->validationMessages([
                                        'unique' => 'Estas iniciales ya están en uso.',
                                    ]),
                                Select::make('sincronizacion')
                                    ->label('Sincronización')
                                    ->native(false)
                                    ->options(self::SINCRONIZACIONES)
                                    ->default('Local / Nube')
                                    ->required(),
                                Toggle::make('mfa')
                                    ->label('MFA habilitado')
                                    ->helperText('Autenticación multifactor.')
                                    ->default(false),
                                Toggle::make('estado')
                                    ->label('Activo')
                                    ->default(true)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Azure AD')
                    ->description('Estado de sincronización e identidad del colaborador en Azure AD.')
                    ->icon(Heroicon::OutlinedCloud)
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextEntry::make('iniciales')
                            ->label('Iniciales')
                            ->badge()
                            ->color('info')
                            ->placeholder('—'),
                        TextEntry::make('sincronizacion')
                            ->label('Sincronización')
                            ->badge()
                            ->color(fn (?string $state): string => self::colorSincronizacion($state))
                            ->placeholder('—'),
                        IconEntry::make('mfa')
                            ->label('MFA')
                            ->boolean(),
                        IconEntry::make('estado')
                            ->label('Activo')
                            ->boolean(),
                    ]),
                static::registroInfolistSection(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->columns([
                TextColumn::make('iniciales')
                    ->label('Iniciales')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                TextColumn::make('sincronizacion')
                    ->label('Sincronización')
                    ->badge()
                    ->color(fn (?string $state): string => self::colorSincronizacion($state))
                    ->placeholder('—'),
                IconColumn::make('mfa')
                    ->label('MFA')
                    ->boolean()
                    ->sortable(),
                IconColumn::make('estado')
                    ->label('Activo')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->label('Eliminado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('sincronizacion')
                    ->label('Sincronización')
                    // Incluye el valor retirado del formulario para poder ubicar cuentas antiguas.
                    ->options([...self::SINCRONIZACIONES, 'Local / No sincronizado' => 'Local / No sincronizado'])
                    ->native(false),
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        '1' => 'Activo',
                        '0' => 'Inactivo',
                    ])
                    ->native(false)
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                        ? $query
                        : $query->where('estado', (bool) (int) $data['value'])),
                SelectFilter::make('mfa')
                    ->label('MFA')
                    ->options([
                        '1' => 'Habilitado',
                        '0' => 'Deshabilitado',
                    ])
                    ->native(false)
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                        ? $query
                        : $query->where('mfa', (bool) (int) $data['value'])),
                TrashedFilter::make()
                    ->label('Estado del registro'),
            ])
            ->headerActions([
                // Una cuenta por usuario: el botón desaparece si ya tiene una vigente.
                CreateAction::make()
                    ->label('Registrar cuenta')
                    ->visible(fn (): bool => ! $this->tieneCuentaVigente())
                    ->before(function (CreateAction $action): void {
                        if (! $this->tieneCuentaVigente()) {
                            return;
                        }

                        Notification::make()
                            ->danger()
                            ->title('Este usuario ya tiene una cuenta Azure AD registrada.')
                            ->send();

                        $action->halt();
                    })
                    ->successNotificationTitle('Cuenta Azure AD registrada correctamente'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label('Ver'),
                    EditAction::make()
                        ->label('Editar')
                        ->visible(fn (AzureAd $record): bool => ! $record->trashed()),
                    DeleteAction::make()
                        ->label('Eliminar')
                        ->visible(fn (AzureAd $record): bool => ! $record->trashed())
                        ->successNotificationTitle('Cuenta Azure AD eliminada correctamente'),
                    ForceDeleteAction::make()
                        ->label('Eliminar permanentemente')
                        ->visible(fn (AzureAd $record): bool => $record->trashed())
                        ->successNotificationTitle('Cuenta Azure AD eliminada permanentemente'),
                    RestoreAction::make()
                        ->label('Restaurar')
                        ->visible(fn (AzureAd $record): bool => $record->trashed() && ! $this->tieneCuentaVigente())
                        ->successNotificationTitle('Cuenta Azure AD restaurada correctamente'),
                ])
                    ->label('Acciones')
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->color('info')
                    ->button()
                    ->tooltip('Acciones'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Eliminar seleccionados')
                        ->successNotificationTitle('Cuentas Azure AD eliminadas correctamente'),
                    ForceDeleteBulkAction::make()
                        ->label('Eliminar permanentemente')
                        ->successNotificationTitle('Cuentas Azure AD eliminadas permanentemente'),
                    RestoreBulkAction::make()
                        ->label('Restaurar seleccionados')
                        ->successNotificationTitle('Cuentas Azure AD restauradas correctamente'),
                ])
                    ->label('Acciones masivas'),
            ]);
    }

    /**
     * Cuenta sin eliminar del usuario dueño de la ficha.
     */
    private function tieneCuentaVigente(): bool
    {
        return AzureAd::query()
            ->where('usuario_id', $this->getOwnerRecord()->getKey())
            ->exists();
    }

    private static function colorSincronizacion(?string $estado): string
    {
        return match ($estado) {
            'Nube' => 'success',
            'Local / Nube' => 'warning',
            'Local / No sincronizado', 'Error' => 'danger',
            default => 'gray',
        };
    }
}
