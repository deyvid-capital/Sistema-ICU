<?php

namespace CapitalSafi\Breezy\Concerns\Plugin;

use BackedEnum;
use CapitalSafi\Breezy\Pages\MyProfilePage;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\Rules\Password;

trait HasMyProfile
{
    protected array $myProfile = [];

    protected ?string $customMyProfilePageClass = null;

    protected ?Closure $canAccessMyProfile = null;

    /** @var ?Closure */
    protected $avatarUploadComponent;

    protected array $ignoredMyProfileComponents = [];

    protected array $registeredMyProfileComponents = [];

    /**
     * Claves de las secciones de «Mi perfil» que se muestran, en orden. `null` = todas, por `$sort`.
     *
     * @var list<string>|null
     */
    protected ?array $myProfileSections = null;

    /** @var array<int, mixed>|Closure|null */
    protected array|Closure|null $personalInfoFields = null;

    /** @var list<string> */
    protected array $personalInfoReadOnly = [];

    protected ?Closure $personalInfoSaveUsing = null;

    protected int $personalInfoColumns = 2;

    protected ?string $personalInfoHeading = null;

    protected ?string $personalInfoDescription = null;

    protected ?Closure $passwordAfterChange = null;

    protected bool $passwordRevealable = true;

    protected ?string $passwordHeading = null;

    protected ?string $passwordDescription = null;

    public function myProfile(bool $condition = true, bool $shouldRegisterUserMenu = true, bool $shouldRegisterNavigation = false, bool $hasAvatars = false, string $slug = 'my-profile', ?string $navigationGroup = null, string|Closure|null $userMenuLabel = null, string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle): static
    {
        $this->myProfile = get_defined_vars();

        return $this;
    }

    /**
     * Quién puede abrir «Mi perfil». Sin este callback, cualquier usuario autenticado.
     * Si no puede, el enlace desaparece del menú de usuario y la página responde 403.
     */
    public function canAccessMyProfile(?Closure $callback): static
    {
        $this->canAccessMyProfile = $callback;

        return $this;
    }

    public function userCanAccessMyProfile(): bool
    {
        return $this->canAccessMyProfile ? (bool) app()->call($this->canAccessMyProfile) : true;
    }

    /** @param class-string<Pages\MyProfilePage> $class */
    public function customMyProfilePage(string $class): static
    {
        $this->customMyProfilePageClass = $class;

        return $this;
    }

    /**
     * Etiqueta del enlace a «Mi perfil» en el menú de usuario. Acepta una closure para traducirla
     * al mostrarla (no al configurar el panel, cuando las traducciones del paquete aún no cargaron).
     */
    public function getUserMenuLabel(): ?string
    {
        return $this->evaluate($this->myProfile['userMenuLabel'] ?? null);
    }

    public function hasAvatars()
    {
        return $this->myProfile['hasAvatars'];
    }

    public function slug()
    {
        return $this->myProfile['slug'];
    }

    public function avatarUploadComponent(Closure $component): static
    {
        $this->avatarUploadComponent = $component;

        return $this;
    }

    public function getAvatarUploadComponent()
    {
        $fileUpload = FileUpload::make('avatar_url')
            ->label(__('filament-breezy::default.fields.avatar'))
            ->avatar()
            ->disk('public')
            ->directory('avatars')
            ->visible('public');

        return is_null($this->avatarUploadComponent) ? $fileUpload : $this->evaluate($this->avatarUploadComponent, namedInjections: [
            'fileUpload' => $fileUpload,
        ]);
    }

    public function withoutMyProfileComponents(array|Closure $components): static
    {
        $this->ignoredMyProfileComponents = is_array($components) ? $components : $this->evaluate($components);

        return $this;
    }

    public function myProfileComponents(array $components): static
    {
        $merged = [
            ...$components,
            ...$this->registeredMyProfileComponents,
        ];

        // Ensure we have string keys
        $merged = array_combine(
            array_map('strval', array_keys($merged)),
            array_values($merged)
        );

        $this->registeredMyProfileComponents = $merged;

        return $this;
    }

    public function getRegisteredMyProfileComponents(): array
    {
        $ignoredComponents = is_array($this->ignoredMyProfileComponents)
            ? $this->ignoredMyProfileComponents
            : $this->evaluate($this->ignoredMyProfileComponents);

        $components = collect($this->registeredMyProfileComponents)
            ->filter(
                fn (string $component) => $component::canView()
            )
            ->except($ignoredComponents)
            ->sortBy(
                fn (string $component) => $component::getSort()
            );

        if ($this->myProfileSections !== null) {
            $order = array_flip($this->myProfileSections);
            $components = $components
                ->only($this->myProfileSections)
                ->sortBy(fn (string $component, string $key): int => $order[$key]);
        }

        if ($this->shouldForceTwoFactor()) {
            $components = $components->only(['two_factor_authentication']);
        }

        return $components->all();
    }

    /**
     * Elige qué secciones de «Mi perfil» se muestran y en qué orden, por su clave
     * (`personal_info`, `update_password`, `two_factor_authentication`, `browser_sessions`,
     * `passkeys`, `sanctum_tokens` o una propia de `myProfileComponents`).
     *
     * @param  list<string>|null  $sections  `null` = todas, ordenadas por `$sort`.
     */
    public function myProfileSections(?array $sections): static
    {
        $this->myProfileSections = $sections === null ? null : array_values($sections);

        return $this;
    }

    /**
     * Sección «Información personal». Los parámetros que no se pasan conservan su valor.
     *
     * @param  array<int, mixed>|Closure|null  $fields  Componentes del formulario (closure con `$user`).
     *                                                  `null` = nombre y correo del original.
     * @param  list<string>|null  $readOnly  Campos que se muestran deshabilitados y nunca se guardan.
     * @param  Closure|null  $saveUsing  `fn ($user, array $data)`: guarda en lugar de `$user->update($data)`.
     */
    public function personalInfo(
        array|Closure|null $fields = null,
        ?array $readOnly = null,
        ?Closure $saveUsing = null,
        ?int $columns = null,
        ?string $heading = null,
        ?string $description = null,
    ): static {
        $this->personalInfoFields = $fields ?? $this->personalInfoFields;
        $this->personalInfoReadOnly = $readOnly ?? $this->personalInfoReadOnly;
        $this->personalInfoSaveUsing = $saveUsing ?? $this->personalInfoSaveUsing;
        $this->personalInfoColumns = $columns ?? $this->personalInfoColumns;
        $this->personalInfoHeading = $heading ?? $this->personalInfoHeading;
        $this->personalInfoDescription = $description ?? $this->personalInfoDescription;

        return $this;
    }

    /**
     * Sección «Contraseña». Los parámetros que no se pasan conservan su valor.
     *
     * @param  array<int, mixed>|Password|null  $rules
     * @param  Closure|null  $afterChange  `fn ($user, string $currentPassword, string $newPassword, string $newHash)`.
     *                                     Corre en la misma transacción que guarda la contraseña:
     *                                     si lanza una excepción, la contraseña no cambia.
     */
    public function password(
        array|Password|null $rules = null,
        ?bool $requiresCurrent = null,
        ?Closure $afterChange = null,
        ?bool $revealable = null,
        ?string $heading = null,
        ?string $description = null,
    ): static {
        $this->passwordUpdateRules = $rules ?? $this->passwordUpdateRules;
        $this->passwordUpdateRequireCurrent = $requiresCurrent ?? $this->passwordUpdateRequireCurrent;
        $this->passwordAfterChange = $afterChange ?? $this->passwordAfterChange;
        $this->passwordRevealable = $revealable ?? $this->passwordRevealable;
        $this->passwordHeading = $heading ?? $this->passwordHeading;
        $this->passwordDescription = $description ?? $this->passwordDescription;

        return $this;
    }

    public function hasCustomPersonalInfoFields(): bool
    {
        return $this->personalInfoFields !== null;
    }

    /**
     * @return array<int, mixed>
     */
    public function getPersonalInfoFields(?Authenticatable $user = null): array
    {
        return (array) $this->evaluate($this->personalInfoFields, ['user' => $user]);
    }

    /**
     * @return list<string>
     */
    public function getPersonalInfoReadOnly(): array
    {
        return $this->personalInfoReadOnly;
    }

    public function getPersonalInfoSaveUsing(): ?Closure
    {
        return $this->personalInfoSaveUsing;
    }

    public function getPersonalInfoColumns(): int
    {
        return $this->personalInfoColumns;
    }

    public function getPersonalInfoHeading(): string
    {
        return $this->personalInfoHeading ?? __('filament-breezy::default.profile.personal_info.heading');
    }

    public function getPersonalInfoDescription(): string
    {
        return $this->personalInfoDescription ?? __('filament-breezy::default.profile.personal_info.subheading');
    }

    public function getPasswordAfterChange(): ?Closure
    {
        return $this->passwordAfterChange;
    }

    public function isPasswordRevealable(): bool
    {
        return $this->passwordRevealable;
    }

    public function getPasswordHeading(): string
    {
        return $this->passwordHeading ?? __('filament-breezy::default.profile.password.heading');
    }

    public function getPasswordDescription(): string
    {
        return $this->passwordDescription ?? __('filament-breezy::default.profile.password.subheading');
    }

    public function passwordUpdateRules(array|Password $rules, bool $requiresCurrentPassword = true): static
    {
        $this->passwordUpdateRules = $rules;
        $this->passwordUpdateRequireCurrent = $requiresCurrentPassword;

        return $this;
    }

    public function getPasswordUpdateRequiresCurrent(): bool
    {
        return $this->passwordUpdateRequireCurrent;
    }

    public function getPasswordUpdateRules(): array
    {
        return $this->passwordUpdateRules ?: [Password::defaults()];
    }

    public function shouldRegisterNavigation(string $key)
    {
        return $this->{$key}['shouldRegisterNavigation'];
    }

    public function getNavigationIcon(string $key)
    {
        return $this->{$key}['navigationIcon'];
    }

    public function getNavigationGroup(string $key)
    {
        return $this->{$key}['navigationGroup'] ?? null;
    }

    protected function getMyProfilePageClass(): string
    {
        return $this->customMyProfilePageClass ?? MyProfilePage::class;
    }
}
