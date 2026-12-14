<?php

namespace App\Models;

use App\Enums\EstadoCertificadoFirma;
use App\Enums\OrigenRecepcion;
use App\Enums\PermisoMenuUsuario;
use App\Models\Concerns\CascadesDependentSoftDeletes;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\LogsIcuActivity;
use App\Models\Concerns\PreventsForceDeleteWithDependents;
use App\Services\Asignaciones\AsignacionesCelular;
use App\Services\Asignaciones\AsignacionesEquipo;
use CapitalSafi\Breezy\Contracts\TwoFactorAuthenticatable as TwoFactorAuthenticatableContract;
use CapitalSafi\Breezy\Support\UserSessions;
use CapitalSafi\Breezy\Traits\TwoFactorAuthenticatable;
use CapitalSafi\Shield\Concerns\HasFastPermissionChecks;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Concerns\CausesActivity;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['id', 'name', 'nombres', 'apellidos', 'carnet', 'id_area', 'id_cargo', 'email', 'telefono', 'password', 'email_verified_at', 'acceso_habilitado', 'acceso_expira_at', 'requiere_2fa'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, TwoFactorAuthenticatableContract
{
    /** @use HasFactory<UserFactory> */
    use CascadesDependentSoftDeletes,
        CausesActivity,
        HasFactory,
        HasFastPermissionChecks,
        HasRoles,
        HasUuids,
        LogsIcuActivity,
        Notifiable,
        PreventsForceDeleteWithDependents,
        SoftDeletes,
        TwoFactorAuthenticatable {
            HasFastPermissionChecks::hasPermissionTo insteadof HasRoles;
            HasRoles::hasPermissionTo as protected spatieHasPermissionTo;
        }

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'acceso_habilitado' => true,
        'requiere_2fa' => false,
        'intentos_fallidos' => 0,
    ];

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if (! $user->isDirty('email')) {
                return;
            }

            $component = Livewire::current();

            if ($component && $component::class === 'App\\Livewire\\Profile\\PersonalInfo') {
                $user->email = $user->getOriginal('email');
            }
        });

        static::deleting(function (User $user): void {
            if ($user->isForceDeleting()) {
                return;
            }

            $user->recibirDispositivosEntregados();
        });
    }

    /**
     * Las asignaciones no tienen papelera: al mandar al usuario a la papelera se
     * registra la recepción automática de sus equipos y celulares con fecha de
     * hoy, para que queden libres y el historial se conserve.
     */
    protected function recibirDispositivosEntregados(): void
    {
        $hoy = today();

        $this->asignacionesEquipos()->whereNull('fecha_fin')->get()->each(
            fn (AsignacionEquipo $asignacion) => app(AsignacionesEquipo::class)
                ->cerrarAutomaticamente($asignacion, $hoy, OrigenRecepcion::UsuarioEliminado),
        );

        $this->asignacionesCelulares()->whereNull('fecha_fin')->get()->each(
            fn (AsigCelular $asignacion) => app(AsignacionesCelular::class)
                ->cerrarAutomaticamente($asignacion, $hoy, OrigenRecepcion::UsuarioEliminado),
        );
    }

    /**
     * @var array<int, string>
     */
    protected static array $forceDeleteGuardedRelations = [
        'movimientos',
        'accesosSharepoint',
        'accesosSistemas',
        'accesosDaza',
        'accesosInternet',
        'accesosVirtual',
        'fortitokens',
        'softwareUsuarios',
        'softwareExcepciones',
        'licenciasUsuarios',
        'azureAd',
        'unidadesCompartidas',
        'asignacionesEquipos',
        'asignacionesCelulares',
        'firmantes',
        'certificadosFirma',
    ];

    /**
     * @return array<string>
     */
    protected function dependentSoftDeleteRelations(): array
    {
        return [
            'movimientos',
            'accesosSharepoint',
            'accesosSistemas',
            'accesosDaza',
            'accesosInternet',
            'accesosVirtual',
            'fortitokens',
            'softwareUsuarios',
            'softwareExcepciones',
            'licenciasUsuarios',
            'azureAd',
            'unidadesCompartidas',
        ];
    }

    /**
     * Determina si el usuario puede entrar al panel.
     *
     * Requiere: acceso habilitado y vigente, no estar bloqueado por intentos
     * fallidos, tener al menos un rol asignado y no estar eliminado. La guía de
     * usuario (panel `guia`) además exige su permiso.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->motivoAccesoDenegado() !== null) {
            return false;
        }

        return $panel->getId() !== 'guia' || PermisoMenuUsuario::GuiaUsuario->permite($this);
    }

    /**
     * Motivo por el que el usuario no puede entrar al panel, o null si puede.
     * Se usa tanto para gatear el acceso como para mostrar un mensaje claro en el login.
     */
    public function motivoAccesoDenegado(): ?string
    {
        if ($this->trashed()) {
            return 'Tu usuario fue eliminado. Contacta a un administrador.';
        }

        if (! $this->acceso_habilitado) {
            return 'Tu acceso al sistema está deshabilitado. Contacta a un administrador.';
        }

        if ($this->acceso_expira_at !== null && ! $this->acceso_expira_at->isFuture()) {
            return 'Tu acceso venció el '.$this->acceso_expira_at->format('d/m/Y H:i').'. Contacta a un administrador.';
        }

        if ($this->estaBloqueado()) {
            return 'Tu cuenta está bloqueada por intentos fallidos. Contacta a un administrador.';
        }

        if (! $this->roles()->exists()) {
            return 'Tu usuario no tiene un rol asignado. Contacta a un administrador.';
        }

        return null;
    }

    /**
     * El acceso está habilitado y, si tiene vencimiento, aún no expira.
     * (No contempla bloqueo ni rol; eso lo evalúa canAccessPanel).
     */
    public function tieneAccesoVigente(): bool
    {
        return $this->acceso_habilitado
            && ($this->acceso_expira_at === null || $this->acceso_expira_at->isFuture());
    }

    /**
     * El usuario está bloqueado por intentos de inicio de sesión fallidos.
     */
    public function estaBloqueado(): bool
    {
        return $this->bloqueado_at !== null;
    }

    /**
     * Registra un intento de inicio de sesión fallido; al alcanzar el máximo
     * configurado, bloquea la cuenta y cierra sus sesiones activas.
     */
    public function registrarIntentoFallido(): void
    {
        $this->increment('intentos_fallidos');

        if ($this->intentos_fallidos >= (int) config('acceso.max_intentos_fallidos', 5) && ! $this->estaBloqueado()) {
            $this->forceFill(['bloqueado_at' => now()])->save();
            UserSessions::for($this)->terminate();
        }
    }

    /**
     * Desbloqueo manual por un administrador.
     */
    public function desbloquear(): void
    {
        $this->forceFill([
            'intentos_fallidos' => 0,
            'bloqueado_at' => null,
        ])->save();
    }

    /**
     * Reinicia el contador tras un inicio de sesión exitoso.
     */
    public function resetearIntentosFallidos(): void
    {
        if ($this->intentos_fallidos === 0 && $this->bloqueado_at === null) {
            return;
        }

        $this->forceFill([
            'intentos_fallidos' => 0,
            'bloqueado_at' => null,
        ])->save();
    }

    /**
     * Get the area that the user belongs to.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'id_area', 'id_area');
    }

    /**
     * Get the position that the user belongs to.
     */
    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'id_cargo', 'id_cargo');
    }

    /**
     * Get the movements for the user.
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'usuario_id');
    }

    /**
     * Get the user's most recent movement.
     */
    public function ultimoMovimiento(): HasOne
    {
        return $this->hasOne(Movimiento::class, 'usuario_id')->latestOfMany('fecha');
    }

    /**
     * Indica si el usuario está de Alta según su último movimiento.
     * true = Alta, false = Baja o sin movimientos.
     */
    public function estaDeAlta(): bool
    {
        return $this->ultimoMovimiento?->tipo === 'Alta';
    }

    /**
     * Get the SharePoint accesses for the user.
     */
    public function accesosSharepoint(): HasMany
    {
        return $this->hasMany(AccesoSharepoint::class, 'usuario_id');
    }

    /**
     * Get the system accesses for the user.
     */
    public function accesosSistemas(): HasMany
    {
        return $this->hasMany(AccesoSistema::class, 'usuario_id');
    }

    /**
     * Get the DAZA accesses for the user.
     */
    public function accesosDaza(): HasMany
    {
        return $this->hasMany(AccesoDaza::class, 'usuario_id');
    }

    /**
     * Get the internet accesses for the user.
     */
    public function accesosInternet(): HasMany
    {
        return $this->hasMany(AccesoInternet::class, 'usuario_id');
    }

    /**
     * Accesos a máquinas virtuales (y VPN opcional) del colaborador.
     */
    public function accesosVirtual(): HasMany
    {
        return $this->hasMany(AccesoVirtual::class, 'usuario_id');
    }

    /**
     * FortiToken del colaborador (producción, contingencia...), uno por nombre.
     */
    public function fortitokens(): HasMany
    {
        return $this->hasMany(UsuarioFortitoken::class, 'usuario_id')->orderBy('nombre_token');
    }

    /**
     * Get the software assignments for the user.
     */
    public function softwareUsuarios(): HasMany
    {
        return $this->hasMany(SoftwareUsuario::class, 'usuario_id');
    }

    /**
     * Get the software exceptions for the user.
     */
    public function softwareExcepciones(): HasMany
    {
        return $this->hasMany(SoftwareExc::class, 'usuario_id');
    }

    /**
     * Get the license assignments for the user.
     */
    public function licenciasUsuarios(): HasMany
    {
        return $this->hasMany(LicenciaUsuario::class, 'usuario_id');
    }

    /**
     * The licenses that belong to the user.
     */
    public function licencias(): BelongsToMany
    {
        return $this->belongsToMany(
            Licencia::class,
            'licencias_usuarios',
            'usuario_id',
            'licencia_id',
            'id',
            'id'
        )->withPivot(['fecha', 'estado'])->withTimestamps();
    }

    /**
     * Firmas digitales (.p12) del usuario, incluido el historial de renovaciones.
     */
    public function certificadosFirma(): HasMany
    {
        return $this->hasMany(CertificadoFirma::class, 'usuario_id');
    }

    /**
     * Firma digital con la que el usuario firma hoy (como máximo una).
     */
    public function certificadoFirmaActivo(): HasOne
    {
        return $this->hasOne(CertificadoFirma::class, 'usuario_id')
            ->where('estado', EstadoCertificadoFirma::Activo);
    }

    /**
     * Get the Azure AD records for the user.
     */
    public function azureAd(): HasMany
    {
        return $this->hasMany(AzureAd::class, 'usuario_id');
    }

    /**
     * Get the shared folder accesses for the user.
     */
    public function unidadesCompartidas(): HasMany
    {
        return $this->hasMany(AccUdCompartida::class, 'usuario_id');
    }

    /**
     * Get the equipment assignments for the user.
     */
    public function asignacionesEquipos(): HasMany
    {
        return $this->hasMany(AsignacionEquipo::class, 'usuario_id');
    }

    /**
     * Get the phone assignments for the user.
     */
    public function asignacionesCelulares(): HasMany
    {
        return $this->hasMany(AsigCelular::class, 'usuario_id');
    }

    /**
     * Get the signatures for the user.
     */
    public function firmantes(): HasMany
    {
        return $this->hasMany(Firmante::class, 'usuario_id');
    }

    /**
     * Preferencias de notificación (por tipo de evento y canal).
     */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class, 'usuario_id');
    }

    /**
     * Indica si el usuario debe recibir un tipo de evento por un canal dado.
     * Por defecto true (opt-out): sólo una preferencia explícita lo desactiva.
     */
    public function debeRecibir(string $tipoEvento, string $canal): bool
    {
        if (! $this->exists) {
            return true;
        }

        return $this->notificationPreferences()
            ->where('tipo_evento', $tipoEvento)
            ->where('canal', $canal)
            ->value('habilitado') ?? true;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'acceso_habilitado' => 'boolean',
            'requiere_2fa' => 'boolean',
            'acceso_expira_at' => 'datetime',
            'bloqueado_at' => 'datetime',
            'graph_cuenta_activa' => 'boolean',
            'graph_sincronizado_at' => 'datetime',
        ];
    }
}
