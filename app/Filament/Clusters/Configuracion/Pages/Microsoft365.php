<?php

namespace App\Filament\Clusters\Configuracion\Pages;

use App\Enums\ModoCredencialGraph;
use App\Enums\SeccionConfiguracion;
use App\Exceptions\MicrosoftGraph\CertificadoGraphInvalidoException;
use App\Exceptions\MicrosoftGraph\ConfiguracionGraphException;
use App\Filament\Clusters\Configuracion\ConfiguracionCluster;
use App\Models\GraphSetting;
use App\Services\MicrosoftGraph\AlmacenCertificadoGraph;
use App\Services\MicrosoftGraph\CertificadoGraph;
use App\Services\MicrosoftGraph\GraphConfigService;
use App\Services\MicrosoftGraph\LectorCertificadoGraph;
use App\Services\MicrosoftGraph\ProbarConexionGraph;
use App\Support\Auditoria\AuditorConfiguracion;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Conexión de solo lectura con Microsoft Graph (una sola fila en graph_settings).
 * El certificado se sube y se guarda cifrado en el disco privado; el secreto y
 * la contraseña del certificado se cifran con APP_KEY y nunca se vuelven a mostrar.
 */
class Microsoft365 extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    protected string $view = 'filament.clusters.configuracion.pages.microsoft-365';

    protected static ?string $cluster = ConfiguracionCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloud;

    protected static ?string $navigationLabel = 'Microsoft 365';

    protected static ?string $title = 'Conexión con Microsoft 365';

    protected static ?string $slug = 'microsoft-365';

    protected static ?int $navigationSort = 7;

    private const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /**
     * @var array<string, mixed>
     */
    public ?array $data = [];

    public function mount(): void
    {
        $configuracion = GraphSetting::actual();

        $this->form->fill([
            'activo' => (bool) $configuracion->activo,
            'tenant_id' => $configuracion->tenant_id,
            'client_id' => $configuracion->client_id,
            'dominio' => $configuracion->dominio ?: 'capitalsafi.com',
            'modo_credencial' => ($configuracion->modo_credencial ?? ModoCredencialGraph::Certificado)->value,
            'certificado' => null,
            'certificado_password' => null,
            'client_secret' => null,
        ]);
    }

    public function configuracion(): GraphSetting
    {
        return GraphSetting::actual();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Uso de esta configuración')
                    ->description('Si está desactivada, ICU no pide tokens a Microsoft ni sincroniza licencias.')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->schema([
                        Toggle::make('activo')
                            ->label('Activar la integración con Microsoft 365')
                            ->helperText('Solo lectura: ICU nunca asigna, quita ni modifica licencias en Microsoft.')
                            ->live(),
                    ]),

                Section::make('Aplicación')
                    ->description('App Registration de ICU en Entra ID. Usa una distinta para desarrollo y producción.')
                    ->icon(Heroicon::OutlinedIdentification)
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('tenant_id')
                                ->label('Id del tenant (Directory ID)')
                                ->placeholder('00000000-0000-0000-0000-000000000000')
                                ->required(fn (Get $get): bool => (bool) $get('activo'))
                                ->regex(self::UUID)
                                ->validationMessages(['regex' => 'Debe ser un UUID.'])
                                ->maxLength(36),
                            TextInput::make('client_id')
                                ->label('Id de la aplicación (Client ID)')
                                ->placeholder('00000000-0000-0000-0000-000000000000')
                                ->required(fn (Get $get): bool => (bool) $get('activo'))
                                ->regex(self::UUID)
                                ->validationMessages(['regex' => 'Debe ser un UUID.'])
                                ->maxLength(36),
                            TextInput::make('dominio')
                                ->label('Dominio de los usuarios')
                                ->helperText('Sin @. Solo se leen cuentas cuyo UPN termina en este dominio.')
                                ->prefix('@')
                                ->required(fn (Get $get): bool => (bool) $get('activo'))
                                ->regex('/^[a-z0-9.-]+\.[a-z]{2,}$/i')
                                ->validationMessages(['regex' => 'Escribe solo el dominio, sin @ ni espacios (p. ej. capitalsafi.com).'])
                                ->maxLength(150)
                                ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : GraphConfigService::normalizarDominio($state)),
                        ]),
                    ]),

                Section::make('Credencial')
                    ->description('Preferir certificado. El client secret existe para cuando el certificado todavía no está disponible.')
                    ->icon(Heroicon::OutlinedKey)
                    ->schema([
                        Radio::make('modo_credencial')
                            ->label('Modo')
                            ->options(ModoCredencialGraph::class)
                            ->required()
                            ->inline()
                            ->live(),
                        Text::make(fn (): string => $this->resumenCredencial())
                            ->color(fn (): string => $this->credencialGuardadaValida() ? 'success' : 'gray'),
                        Grid::make(2)
                            ->visible(fn (Get $get): bool => $this->modoDe($get('modo_credencial')) === ModoCredencialGraph::Certificado)
                            ->schema([
                                FileUpload::make('certificado')
                                    ->label(fn (): string => $this->configuracion()->tieneCertificado() ? 'Reemplazar certificado' : 'Certificado (.pem o .pfx)')
                                    ->helperText('El .pem debe incluir la clave privada. ICU calcula la huella al subirlo.')
                                    ->storeFiles(false)
                                    ->maxSize(LectorCertificadoGraph::TAMANO_MAXIMO_KB)
                                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                        if ($value instanceof TemporaryUploadedFile
                                            && ! in_array(strtolower($value->getClientOriginalExtension()), LectorCertificadoGraph::EXTENSIONES, true)) {
                                            $fail('El certificado debe ser un archivo .pem o .pfx.');
                                        }
                                    })
                                    ->required(fn (Get $get): bool => (bool) $get('activo') && ! $this->configuracion()->tieneCertificado()),
                                TextInput::make('certificado_password')
                                    ->label('Contraseña del certificado')
                                    ->password()
                                    ->revealable()
                                    ->autocomplete('new-password')
                                    ->helperText(fn (): string => $this->configuracion()->tienePasswordCertificado()
                                        ? 'Hay una contraseña guardada. Déjalo vacío para no cambiarla.'
                                        : 'Solo si el archivo está protegido.')
                                    ->dehydrated(fn (?string $state): bool => filled($state)),
                            ]),
                        TextInput::make('client_secret')
                            ->label('Client secret')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->visible(fn (Get $get): bool => $this->modoDe($get('modo_credencial')) === ModoCredencialGraph::Secreto)
                            ->helperText(fn (): string => $this->configuracion()->tieneSecreto()
                                ? 'Hay un secreto guardado. Déjalo vacío para no cambiarlo.'
                                : 'Todavía no hay secreto guardado.')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (Get $get): bool => (bool) $get('activo') && ! $this->configuracion()->tieneSecreto()),
                    ]),

                Section::make('Permisos en Entra ID')
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Text::make('Permisos de aplicación de Microsoft Graph, de solo lectura, con consentimiento de un administrador de Microsoft: LicenseAssignment.Read.All (catálogo y asignaciones) y User.Read.All (usuarios y licencias asignadas). Directory.Read.All solo si una prueba demuestra que los anteriores no alcanzan.'),
                        Text::make('No concedas permisos de escritura (User.ReadWrite.All, Directory.ReadWrite.All, Organization.ReadWrite.All). Para revocar el acceso: deshabilita la aplicación en Entra, retira los permisos y revoca el certificado o el secreto.'),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('probar')
                ->label('Probar conexión')
                ->icon(Heroicon::OutlinedSignal)
                ->color('gray')
                ->action('probarConexion'),
            Action::make('quitarCertificado')
                ->label('Quitar certificado')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Se borra el certificado guardado. Si el modo es certificado, la integración no podrá conectarse hasta subir otro.')
                ->visible(fn (): bool => $this->configuracion()->tieneCertificado())
                ->action('quitarCertificado'),
            Action::make('guardar')
                ->label('Guardar cambios')
                ->icon(Heroicon::OutlinedCheck)
                ->action('guardar'),
        ];
    }

    public function guardar(): void
    {
        $datos = $this->form->getState();

        $configuracion = GraphSetting::query()->first() ?? new GraphSetting;
        $original = $configuracion->getOriginal();
        $almacen = app(AlmacenCertificadoGraph::class);
        $rutaAnterior = $configuracion->certificado_ruta;

        $modo = $this->modoDe($datos['modo_credencial'] ?? null);
        $activo = (bool) ($datos['activo'] ?? false);

        $payload = [
            'activo' => $activo,
            'tenant_id' => filled($datos['tenant_id'] ?? null) ? strtolower((string) $datos['tenant_id']) : null,
            'client_id' => filled($datos['client_id'] ?? null) ? strtolower((string) $datos['client_id']) : null,
            'dominio' => $datos['dominio'] ?? null,
            'modo_credencial' => $modo,
        ];

        $archivo = $this->archivoSubido($datos['certificado'] ?? null);
        $certificadoReemplazado = false;

        if ($archivo !== null) {
            [$certificado, $contenido, $password] = $this->leerCertificadoSubido($archivo, $datos['certificado_password'] ?? null, $configuracion);

            $payload += [
                'certificado_ruta' => $almacen->guardar($contenido, strtolower($archivo->getClientOriginalExtension())),
                'certificado_nombre' => $archivo->getClientOriginalName(),
                'certificado_huella' => $certificado->huella,
                'certificado_vence_en' => $certificado->venceEn,
                'certificado_password' => $password,
            ];
            $certificadoReemplazado = true;
        } elseif (filled($datos['certificado_password'] ?? null)) {
            $payload['certificado_password'] = $datos['certificado_password'];
        }

        if (filled($datos['client_secret'] ?? null)) {
            $payload['client_secret'] = $datos['client_secret'];
        }

        $configuracion->fill($payload);

        if ($activo) {
            $this->exigirCredencial($configuracion);
        }

        $configuracion->save();

        if ($certificadoReemplazado && $rutaAnterior !== null && $rutaAnterior !== $configuracion->certificado_ruta) {
            $almacen->eliminar($rutaAnterior);
        }

        app(AuditorConfiguracion::class)->guardado(
            SeccionConfiguracion::Microsoft365,
            $configuracion,
            $original,
            excepto: GraphSetting::SECRETOS,
            extra: array_filter([
                'certificado_reemplazado' => $certificadoReemplazado,
                'password_certificado_actualizada' => filled($datos['certificado_password'] ?? null),
                'secreto_actualizado' => filled($datos['client_secret'] ?? null),
            ]),
        );

        Notification::make()
            ->success()
            ->title('Conexión con Microsoft 365 actualizada')
            ->send();

        $this->redirect(static::getUrl());
    }

    /**
     * Pide un token con lo que hay en el formulario (incluido un certificado
     * recién subido y aún sin guardar). No escribe licencias ni usuarios.
     */
    public function probarConexion(): void
    {
        $datos = $this->form->getState();

        if (! ($datos['activo'] ?? false)) {
            Notification::make()
                ->warning()
                ->title('La integración está desactivada')
                ->body('Actívala para poder probar la conexión.')
                ->send();

            return;
        }

        $guardada = GraphSetting::query()->first();
        $prueba = new GraphSetting;

        if ($guardada !== null) {
            $prueba->setRawAttributes($guardada->getAttributes());
        }

        $prueba->fill([
            'activo' => true,
            'tenant_id' => $datos['tenant_id'] ?? null,
            'client_id' => $datos['client_id'] ?? null,
            'dominio' => $datos['dominio'] ?? null,
            'modo_credencial' => $this->modoDe($datos['modo_credencial'] ?? null),
        ]);

        if (filled($datos['client_secret'] ?? null)) {
            $prueba->client_secret = $datos['client_secret'];
        }

        $archivo = $this->archivoSubido($datos['certificado'] ?? null);
        $certificadoNuevo = $archivo !== null
            ? $this->leerCertificadoSubido($archivo, $datos['certificado_password'] ?? null, $guardada ?? new GraphSetting)[0]
            : null;

        try {
            $conexion = app(GraphConfigService::class)->desdeFila($prueba, $certificadoNuevo);
            $resultado = app(ProbarConexionGraph::class)->probar($conexion);
        } catch (ConfiguracionGraphException $exception) {
            $resultado = ['ok' => false, 'mensaje' => $exception->getMessage(), 'roles' => []];
        }

        $guardada?->forceFill([
            'ultima_prueba_en' => now(),
            'ultima_prueba_ok' => $resultado['ok'],
            'ultima_prueba_mensaje' => mb_substr($resultado['mensaje'], 0, 500),
        ])->save();

        Notification::make()
            ->status($resultado['ok'] ? 'success' : 'danger')
            ->title($resultado['ok'] ? 'Conexión correcta' : 'No se pudo conectar con Microsoft 365')
            ->body($resultado['mensaje'])
            ->persistent()
            ->send();
    }

    public function quitarCertificado(): void
    {
        $configuracion = GraphSetting::query()->first();

        if ($configuracion === null || ! $configuracion->tieneCertificado()) {
            return;
        }

        $original = $configuracion->getOriginal();
        $ruta = $configuracion->certificado_ruta;

        $configuracion->forceFill([
            'certificado_ruta' => null,
            'certificado_nombre' => null,
            'certificado_huella' => null,
            'certificado_vence_en' => null,
            'certificado_password' => null,
        ])->save();

        app(AlmacenCertificadoGraph::class)->eliminar($ruta);

        app(AuditorConfiguracion::class)->guardado(
            SeccionConfiguracion::Microsoft365,
            $configuracion,
            $original,
            excepto: GraphSetting::SECRETOS,
            extra: ['certificado_quitado' => true],
        );

        Notification::make()
            ->success()
            ->title('Certificado quitado')
            ->send();

        $this->redirect(static::getUrl());
    }

    public function resumenCredencial(): string
    {
        $configuracion = $this->configuracion();
        $partes = [];

        if ($configuracion->tieneCertificado()) {
            $texto = "Certificado cargado · huella {$configuracion->huellaCorta()}";

            if ($configuracion->certificado_vence_en !== null) {
                $vence = $configuracion->certificado_vence_en->timezone(config('app.display_timezone'))->format('d/m/Y');
                $texto .= $configuracion->certificadoVigente() ? " · vence el {$vence}" : " · VENCIDO el {$vence}";
            }

            $partes[] = $texto;
        }

        if ($configuracion->tieneSecreto()) {
            $partes[] = 'Secreto guardado';
        }

        return $partes === [] ? 'Todavía no hay credencial guardada.' : implode(' — ', $partes);
    }

    private function credencialGuardadaValida(): bool
    {
        $configuracion = $this->configuracion();

        return $configuracion->modo_credencial === ModoCredencialGraph::Secreto
            ? $configuracion->tieneSecreto()
            : $configuracion->certificadoVigente();
    }

    private function modoDe(mixed $estado): ModoCredencialGraph
    {
        return $estado instanceof ModoCredencialGraph
            ? $estado
            : (ModoCredencialGraph::tryFrom((string) $estado) ?? ModoCredencialGraph::Certificado);
    }

    private function archivoSubido(mixed $estado): ?TemporaryUploadedFile
    {
        if (is_array($estado)) {
            $estado = reset($estado) ?: null;
        }

        return $estado instanceof TemporaryUploadedFile ? $estado : null;
    }

    /**
     * Valida el archivo antes de guardarlo. Prueba con la contraseña escrita,
     * después con la guardada y, por último, sin contraseña.
     *
     * @return array{0: CertificadoGraph, 1: string, 2: ?string}
     */
    private function leerCertificadoSubido(TemporaryUploadedFile $archivo, ?string $password, GraphSetting $configuracion): array
    {
        $contenido = (string) file_get_contents($archivo->getRealPath());
        $extension = $archivo->getClientOriginalExtension();
        $candidatas = filled($password)
            ? [$password]
            : array_values(array_unique(array_filter([
                $configuracion->tienePasswordCertificado() ? $configuracion->certificado_password : null,
                '',
            ], fn (?string $valor): bool => $valor !== null)));

        $error = null;

        foreach ($candidatas as $candidata) {
            try {
                $certificado = app(LectorCertificadoGraph::class)->leer($contenido, $extension, $candidata);
            } catch (CertificadoGraphInvalidoException $exception) {
                $error = $exception;

                continue;
            }

            if (! $certificado->vigente()) {
                $this->rechazar('certificado', 'El certificado está vencido.');
            }

            return [$certificado, $contenido, $candidata === '' ? null : $candidata];
        }

        $this->rechazar('certificado', $error?->getMessage() ?? 'No se pudo leer el certificado.');
    }

    private function exigirCredencial(GraphSetting $configuracion): void
    {
        if ($configuracion->modo_credencial === ModoCredencialGraph::Secreto) {
            if (! $configuracion->tieneSecreto()) {
                $this->rechazar('client_secret', 'Con la integración activa, el modo secreto exige un secreto guardado.');
            }

            return;
        }

        if (! $configuracion->tieneCertificado()) {
            $this->rechazar('certificado', 'Con la integración activa, el modo certificado exige subir un certificado.');
        }

        if (! $configuracion->certificadoVigente()) {
            $this->rechazar('certificado', 'El certificado guardado está vencido. Sube uno vigente.');
        }
    }

    private function rechazar(string $campo, string $mensaje): never
    {
        Notification::make()
            ->danger()
            ->title('No se guardó la conexión')
            ->body($mensaje)
            ->persistent()
            ->send();

        throw ValidationException::withMessages(["data.{$campo}" => $mensaje]);
    }
}
