<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\CanalNotificacion;
use App\Enums\PermisoSeguridadUsuario;
use App\Enums\TipoAcceso;
use App\Enums\TipoEventoNotificacion;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Seguridad\ProteccionSuperAdmin;
use BackedEnum;
use CapitalSafi\Breezy\Filament\Actions\ResetTwoFactorAction;
use CapitalSafi\Breezy\Filament\Actions\TerminateSessionsAction;
use CapitalSafi\Breezy\Filament\Schemas\ActiveSessionsEntry;
use CapitalSafi\Breezy\Filament\Schemas\TwoFactorStatusEntry;
use CapitalSafi\Breezy\Support\UserSessions;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;

class ManageUserSeguridad extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected static ?string $navigationLabel = 'Seguridad';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters)
            && PermisoSeguridadUsuario::permiteAlguno(auth()->user());
    }

    protected function puede(PermisoSeguridadUsuario $permiso): bool
    {
        return $permiso->permite(auth()->user());
    }

    protected function getAllRelationManagers(): array
    {
        return [];
    }

    public function getTitle(): string|Htmlable
    {
        return 'Seguridad — '.$this->getRecordTitle();
    }

    public function form(Schema $schema): Schema
    {
        // Todo en una pantalla: cada bloque aparece solo con su permiso.
        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                $this->seccionContrasena(),
                $this->seccionRoles(),
                $this->seccionAcceso(),
                $this->seccionDosFactores(),
                $this->seccionSesiones()->columnSpanFull(),
                $this->seccionFortitoken()->columnSpanFull(),
                $this->seccionNotificaciones()->columnSpanFull(),
            ]);
    }

    /**
     * Contraseña de acceso al panel. Va con el permiso de Acceso y es opcional:
     * vacía, no cambia la que ya tiene el usuario.
     */
    protected function seccionContrasena(): Section
    {
        return Section::make('Contraseña')
            ->description('Contraseña con la que el usuario entra al panel.')
            ->icon(Heroicon::OutlinedLockClosed)
            ->visible(fn (): bool => $this->puede(PermisoSeguridadUsuario::Acceso))
            ->schema([
                TextInput::make('password')
                    ->label('Nueva contraseña')
                    ->password()
                    ->revealable()
                    ->rule(Password::defaults())
                    ->hintAction($this->accionRecomendacionesContrasena())
                    ->disabled(fn (): bool => ! ProteccionSuperAdmin::puedeCambiarContrasena($this->record))
                    ->dehydrated(fn (?string $state): bool => filled($state)
                        && $this->puede(PermisoSeguridadUsuario::Acceso)
                        && ProteccionSuperAdmin::puedeCambiarContrasena($this->record))
                    ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                    ->autocomplete('new-password')
                    ->helperText(fn (): string => match (true) {
                        ProteccionSuperAdmin::esPropio($this->record) => 'Tu propia contraseña se cambia desde «Mi perfil».',
                        ! ProteccionSuperAdmin::puedeCambiarContrasena($this->record) => 'Solo un super administrador puede cambiar la contraseña de un super administrador.',
                        blank($this->record->password) => 'El usuario aún no tiene contraseña: sin ella no puede iniciar sesión.',
                        default => 'Déjala vacía para conservar la contraseña actual.',
                    }),
            ]);
    }

    /**
     * @return list<string>
     */
    public static function recomendacionesContrasena(): array
    {
        return [
            'Al menos 8 caracteres; mejor si son 12 o más.',
            'Alfanumérica: letras y números.',
            'Mayúsculas y minúsculas.',
            'Recomendado: algún símbolo (por ejemplo ! # $ % & *).',
            'Sin datos personales: nombre, carnet, teléfono ni fecha de nacimiento.',
            'Que no se haya usado antes ni en otro sistema.',
        ];
    }

    /**
     * Ícono junto a la etiqueta: al pasar el mouse muestra las recomendaciones
     * y al hacer clic las abre en un modal (útil en pantallas táctiles).
     */
    protected function accionRecomendacionesContrasena(): Action
    {
        $recomendaciones = static::recomendacionesContrasena();

        return Action::make('recomendacionesContrasena')
            ->label('Recomendaciones')
            ->icon(Heroicon::OutlinedInformationCircle)
            ->iconButton()
            ->color('info')
            ->tooltip(implode(' · ', $recomendaciones))
            ->modalHeading('Recomendaciones para una contraseña segura')
            ->modalIcon(Heroicon::OutlinedLockClosed)
            ->modalContent(new HtmlString(implode('', array_map(
                fn (string $recomendacion): string => '<span class="block">• '.e($recomendacion).'</span>',
                $recomendaciones,
            ))))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cerrar')
            ->modalWidth('md');
    }

    protected function seccionAcceso(): Section
    {
        return Section::make('Acceso')
            ->description('Habilitar la entrada al panel, su vigencia y el bloqueo por intentos fallidos.')
            ->icon(Heroicon::OutlinedKey)
            ->visible(fn (): bool => $this->puede(PermisoSeguridadUsuario::Acceso))
            ->schema([
                Toggle::make('acceso_habilitado')
                    ->label('Acceso habilitado')
                    ->onColor('success')
                    ->offColor('danger')
                    ->disabled(fn (): bool => ProteccionSuperAdmin::esPropio($this->record))
                    ->helperText(fn (): string => ProteccionSuperAdmin::esPropio($this->record)
                        ? 'No puedes cambiar tu propio acceso. Pídele a otro super administrador con acceso vigente que lo haga.'
                        : 'Si se desactiva, el usuario no puede entrar al panel (se cierran sus sesiones al guardar).'),
                Grid::make(['default' => 1, 'md' => 2])->schema([
                    Select::make('tipo_acceso')
                        ->label('Vigencia del acceso')
                        ->options([
                            TipoAcceso::Indefinido->value => TipoAcceso::Indefinido->getLabel(),
                            TipoAcceso::Definido->value => TipoAcceso::Definido->getLabel(),
                        ])
                        ->default(TipoAcceso::Indefinido->value)
                        ->selectablePlaceholder(false)
                        ->native(false)
                        ->live()
                        ->disabled(fn (): bool => ProteccionSuperAdmin::esPropio($this->record))
                        ->afterStateUpdated(function (Set $set, ?string $state): void {
                            if ($state === TipoAcceso::Indefinido->value) {
                                $set('acceso_expira_at', null);
                            }
                        })
                        ->dehydrated(false),
                    DateTimePicker::make('acceso_expira_at')
                        ->label('Acceso hasta')
                        ->placeholder('Selecciona fecha y hora límite')
                        ->seconds(false)
                        ->minDate(now())
                        ->disabled(fn (): bool => ProteccionSuperAdmin::esPropio($this->record))
                        ->required(fn (Get $get): bool => $get('tipo_acceso') === TipoAcceso::Definido->value)
                        ->hidden(fn (Get $get): bool => $get('tipo_acceso') !== TipoAcceso::Definido->value)
                        ->dehydrateStateUsing(fn ($state, Get $get) => $get('tipo_acceso') === TipoAcceso::Definido->value ? $state : null),
                ]),
                Placeholder::make('estado_bloqueo')
                    ->label('Estado de bloqueo')
                    ->content(fn (): string => $this->record->estaBloqueado()
                        ? 'Bloqueado desde '.$this->record->bloqueado_at?->format('d/m/Y H:i').' ('.$this->record->intentos_fallidos.' intentos fallidos).'
                        : 'Sin bloqueo ('.$this->record->intentos_fallidos.' intentos fallidos registrados).'),
                Actions::make([
                    Action::make('desbloquear')
                        ->label('Desbloquear usuario')
                        ->icon(Heroicon::OutlinedLockOpen)
                        ->color('warning')
                        ->visible(fn (): bool => $this->record->estaBloqueado())
                        ->authorize(fn (): bool => $this->puede(PermisoSeguridadUsuario::Acceso))
                        ->requiresConfirmation()
                        ->modalHeading('Desbloquear usuario')
                        ->modalDescription('Se reinicia el contador de intentos y el usuario podrá volver a iniciar sesión.')
                        ->action(function (): void {
                            $this->record->desbloquear();
                            $this->record->refresh();

                            Notification::make()->success()->title('Usuario desbloqueado')->send();
                        }),
                ]),
            ]);
    }

    protected function seccionRoles(): Section
    {
        return Section::make('Roles')
            ->description('Los roles definen qué puede ver y hacer en el sistema.')
            ->icon(Heroicon::OutlinedUserGroup)
            ->visible(fn (): bool => $this->puede(PermisoSeguridadUsuario::Roles))
            ->schema([
                Select::make('roles')
                    ->label('Roles')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->disabled(fn (): bool => ! ProteccionSuperAdmin::puedeCambiarRoles($this->record))
                    // Nunca deshabilitar una opción que ya está elegida: Filament la rechaza al validar
                    // y no deja guardar nada de la página. Quitarse super_admin lo frena erroresAlGuardar().
                    ->disableOptionWhen(fn (string $value): bool => ! ProteccionSuperAdmin::actorEsSuperAdmin()
                        && (int) $value === ProteccionSuperAdmin::idRolSuperAdmin())
                    ->helperText(fn (): string => match (true) {
                        ! ProteccionSuperAdmin::puedeCambiarRoles($this->record) => ProteccionSuperAdmin::esPropio($this->record)
                            ? 'Solo un super administrador puede cambiar tus propios roles.'
                            : 'Solo un super administrador puede cambiar los roles de un super administrador.',
                        ! ProteccionSuperAdmin::actorEsSuperAdmin() => 'Solo un super administrador puede dar o quitar el rol super_admin.',
                        ProteccionSuperAdmin::esPropio($this->record)
                            && ! ProteccionSuperAdmin::existeOtroSuperAdminActivo($this->record) => 'No puedes quitarte super_admin: no hay otro super administrador con acceso vigente.',
                        default => 'Sin al menos un rol, el usuario no puede entrar al panel.',
                    }),
            ]);
    }

    protected function seccionDosFactores(): Section
    {
        return Section::make('Verificación en dos pasos (2FA)')
            ->description('Estado del 2FA del usuario y si se le exige configurarlo.')
            ->icon(Heroicon::OutlinedShieldCheck)
            ->visible(fn (): bool => $this->puede(PermisoSeguridadUsuario::DosFactores))
            ->schema([
                TwoFactorStatusEntry::make(),
                Toggle::make('requiere_2fa')
                    ->label('Exigir 2FA a este usuario')
                    ->onColor('success')
                    ->helperText('Si se activa, el usuario deberá configurar el 2FA antes de poder usar el sistema.'),
                Actions::make([
                    // La auditoría la registra el listener AuditarDosFactores (evento TwoFactorDisabled).
                    ResetTwoFactorAction::make()
                        ->record(fn (): User => $this->record)
                        ->authorize(fn (): bool => $this->puede(PermisoSeguridadUsuario::DosFactores)),
                ]),
            ]);
    }

    protected function seccionSesiones(): Section
    {
        return Section::make('Sesiones activas')
            ->description('Dispositivos con sesión abierta en este momento.')
            ->icon(Heroicon::OutlinedComputerDesktop)
            ->visible(fn (): bool => $this->puede(PermisoSeguridadUsuario::Sesiones))
            ->schema([
                ActiveSessionsEntry::make(),
                Actions::make([
                    TerminateSessionsAction::make()
                        ->record(fn (): User => $this->record)
                        ->authorize(fn (): bool => $this->puede(PermisoSeguridadUsuario::Sesiones)
                            && ProteccionSuperAdmin::puedeCerrarSesiones($this->record)),
                ]),
            ]);
    }

    protected function seccionFortitoken(): Section
    {
        return Section::make('FortiToken')
            ->description('Tokens físicos o móviles asignados al usuario. El serial se guarda cifrado.')
            ->icon(Heroicon::OutlinedDevicePhoneMobile)
            ->visible(fn (): bool => $this->puede(PermisoSeguridadUsuario::Fortitoken))
            ->schema([
                Repeater::make('fortitokens')
                    ->hiddenLabel()
                    ->relationship()
                    // El serial está en $hidden y no llega en el arreglo del registro.
                    ->mutateRelationshipDataBeforeFillUsing(fn (array $data): array => [
                        ...$data,
                        'serial' => $this->record->fortitokens->firstWhere('id', $data['id'] ?? null)?->serial,
                    ])
                    ->schema([
                        TextInput::make('nombre_token')
                            ->label('Nombre del token')
                            ->datalist(['Producción', 'Contingencia'])
                            ->placeholder('Producción, Contingencia...')
                            ->required()
                            ->maxLength(100)
                            ->distinct(),
                        TextInput::make('serial')
                            ->label('Serial FortiToken')
                            ->password()
                            ->revealable()
                            ->required()
                            ->maxLength(100)
                            ->helperText('Se guarda cifrado.'),
                        Toggle::make('estado')
                            ->label('Activo')
                            ->default(true)
                            ->inline(false)
                            ->helperText('Si se desactiva, el serial se conserva pero el token queda inactivo.'),
                    ])
                    ->columns(3)
                    ->itemLabel(fn (array $state): ?string => $state['nombre_token'] ?? null)
                    ->addActionLabel('Agregar FortiToken')
                    ->defaultItems(0)
                    ->reorderable(false)
                    ->collapsible(),
            ]);
    }

    protected function seccionNotificaciones(): Section
    {
        $fieldsets = [];

        foreach (TipoEventoNotificacion::cases() as $tipo) {
            $toggles = [];
            $aviso = $tipo->avisoAlDesactivar();

            foreach (CanalNotificacion::cases() as $canal) {
                $toggles[] = Toggle::make($this->prefKey($tipo->value, $canal->value))
                    ->label($canal->getLabel())
                    ->default(true)
                    ->dehydrated(false)
                    ->inline(false)
                    ->live(condition: $aviso !== null);
            }

            if ($aviso !== null) {
                $toggles[] = Callout::make('Qué pasa si lo desactivas')
                    ->warning()
                    ->description($aviso)
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => collect(CanalNotificacion::cases())
                        ->contains(fn (CanalNotificacion $canal): bool => ! $get($this->prefKey($tipo->value, $canal->value))));
            }

            $fieldsets[] = Fieldset::make($tipo->getLabel())
                ->schema($toggles)
                ->columns(count(CanalNotificacion::cases()));
        }

        return Section::make('Notificaciones')
            ->description('Qué avisos recibe el usuario y por qué canal.')
            ->icon(Heroicon::OutlinedBell)
            ->visible(fn (): bool => $this->puede(PermisoSeguridadUsuario::Notificaciones))
            ->schema($fieldsets);
    }

    protected function prefKey(string $tipo, string $canal): string
    {
        return "pref__{$tipo}__{$canal}";
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['tipo_acceso'] = $this->record->acceso_expira_at !== null
            ? TipoAcceso::Definido->value
            : TipoAcceso::Indefinido->value;

        foreach (TipoEventoNotificacion::cases() as $tipo) {
            foreach (CanalNotificacion::cases() as $canal) {
                $data[$this->prefKey($tipo->value, $canal->value)] = $this->record->debeRecibir($tipo->value, $canal->value);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // $this->data llega del navegador: sin el permiso no se toma nada de la pestaña Acceso.
        if (! $this->puede(PermisoSeguridadUsuario::Acceso)) {
            unset($data['acceso_habilitado'], $data['acceso_expira_at'], $data['password']);

            return $data;
        }

        $tipo = $this->data['tipo_acceso'] ?? TipoAcceso::Indefinido->value;

        if ($tipo === TipoAcceso::Indefinido->value) {
            $data['acceso_expira_at'] = null;
        } elseif (array_key_exists('acceso_expira_at', $this->data)) {
            $data['acceso_expira_at'] = $this->data['acceso_expira_at'];
        }

        return $data;
    }

    protected function beforeSave(): void
    {
        $formState = $this->puede(PermisoSeguridadUsuario::Acceso)
            ? $this->data
            : array_diff_key($this->data, array_flip(['acceso_habilitado', 'acceso_expira_at', 'tipo_acceso']));

        if (! $this->puede(PermisoSeguridadUsuario::Roles)) {
            unset($formState['roles']);
        }

        $errores = ProteccionSuperAdmin::erroresAlGuardar($this->record, $formState, $formState);

        if ($errores !== []) {
            Notification::make()
                ->title('No se pudo guardar la seguridad')
                ->body(implode(' ', $errores))
                ->danger()
                ->send();

            $this->halt();
        }
    }

    protected function afterSave(): void
    {
        $cambioContrasena = $this->record->wasChanged('password');

        $this->data['password'] = null;

        // Cierra sesiones si el acceso quedó deshabilitado o se cambió la contraseña.
        if (! $this->record->acceso_habilitado || $cambioContrasena) {
            UserSessions::for($this->record)->terminate();
        }

        if (! $this->puede(PermisoSeguridadUsuario::Notificaciones)) {
            return;
        }

        // Persiste la matriz de preferencias de notificación.
        foreach (TipoEventoNotificacion::cases() as $tipo) {
            foreach (CanalNotificacion::cases() as $canal) {
                $this->record->notificationPreferences()->updateOrCreate(
                    ['tipo_evento' => $tipo->value, 'canal' => $canal->value],
                    ['habilitado' => (bool) ($this->data[$this->prefKey($tipo->value, $canal->value)] ?? true)],
                );
            }
        }
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Configuración de seguridad guardada');
    }
}
