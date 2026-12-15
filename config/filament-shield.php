<?php

declare(strict_types=1);

use App\Enums\PermisoMenuUsuario;
use App\Enums\PermisoSeguridadUsuario;
use App\Filament\Clusters\Informes\InformesCluster;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\AccesoSistemas\AccesoSistemaResource;
use App\Filament\Resources\AccesoVirtuals\AccesoVirtualResource;
use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Celulares\CelularResource;
use App\Filament\Resources\Equipos\EquipoResource;
use App\Filament\Resources\Software\SoftwareResource;
use App\Filament\Resources\SolicitudesFirma\SolicitudFirmaResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\MisFirmasPendientesTable;
use CapitalSafi\Shield\Resources\Roles\RoleResource;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;

return [

    /*
    |--------------------------------------------------------------------------
    | Shield Resource
    |--------------------------------------------------------------------------
    |
    | Here you may configure the built-in role management resource. You can
    | customize the URL, choose whether to show model paths, group it under
    | a cluster, and decide which permission tabs to display.
    |
    */

    'shield_resource' => [
        'slug' => 'shield/roles',
        'show_model_path' => true,
        'cluster' => null,
        'tabs' => [
            'pages' => true,
            'widgets' => true,
            'resources' => true,
            'custom_permissions' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenancy
    |--------------------------------------------------------------------------
    |
    | When your application supports teams, Shield will automatically detect
    | and configure the tenant model during setup. This enables tenant-scoped
    | roles and permissions throughout your application.
    |
    */

    'tenant_model' => null,

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | This value contains the class name of your user model. This model will
    | be used for role assignments and must implement the HasRoles trait
    | provided by the Spatie\Permission package.
    |
    */

    'auth_provider_model' => 'App\\Models\\User',

    /*
    |--------------------------------------------------------------------------
    | Super Admin
    |--------------------------------------------------------------------------
    |
    | Here you may define a super admin that has unrestricted access to your
    | application. You can choose to implement this via Laravel's gate system
    | or as a traditional role with all permissions explicitly assigned.
    |
    */

    'super_admin' => [
        'enabled' => true,
        'name' => 'super_admin',
        'define_via_gate' => false,
        'intercept_gate' => 'before',
    ],

    /*
    |--------------------------------------------------------------------------
    | Panel User
    |--------------------------------------------------------------------------
    |
    | When enabled, Shield will create a basic panel user role that can be
    | assigned to users who should have access to your Filament panels but
    | don't need any specific permissions beyond basic authentication.
    |
    */

    'panel_user' => [
        'enabled' => true,
        'name' => 'panel_user',
    ],

    /*
    |--------------------------------------------------------------------------
    | Permission Builder
    |--------------------------------------------------------------------------
    |
    | You can customize how permission keys are generated to match your
    | preferred naming convention and organizational standards. Shield uses
    | these settings when creating permission names from your resources.
    |
    | Supported formats: snake, kebab, pascal, camel, upper_snake, lower_snake
    |
    */

    'permissions' => [
        'separator' => ':',
        'case' => 'pascal',
        'generate' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    |
    | Shield can automatically generate Laravel policies for your resources.
    | When merge is enabled, the methods below will be combined with any
    | resource-specific methods you define in the resources section.
    |
    */

    'policies' => [
        'path' => app_path('Policies'),
        'merge' => true,
        'generate' => true,
        'methods' => [
            'viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'restore',
            'forceDelete', 'forceDeleteAny', 'restoreAny',
        ],
        'single_parameter_methods' => [
            'viewAny',
            'create',
            'deleteAny',
            'forceDeleteAny',
            'restoreAny',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Localization
    |--------------------------------------------------------------------------
    |
    | Shield supports multiple languages out of the box. When enabled, you
    | can provide translated labels for permissions to create a more
    | localized experience for your international users.
    |
    */

    'localization' => [
        'enabled' => false,
        'key' => 'filament-shield::filament-shield.resource_permission_prefixes_labels',
    ],

    /*
    |--------------------------------------------------------------------------
    | Resources
    |--------------------------------------------------------------------------
    |
    | Here you can fine-tune permissions for specific Filament resources.
    | Use the 'manage' array to override the default policy methods for
    | individual resources, giving you granular control over permissions.
    |
    */

    'resources' => [
        'subject' => 'model',
        'manage' => [
            RoleResource::class => [
                'viewAny',
                'view',
                'create',
                'update',
                'delete',
            ],
            // Cancelar envíos de otros usuarios (el creador siempre cancela los suyos).
            SolicitudFirmaResource::class => [
                'cancel',
            ],
        ],
        'exclude' => [
            //
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | Most Filament pages only require view permissions. Pages listed in the
    | exclude array will be skipped during permission generation and won't
    | appear in your role management interface.
    |
    */

    'pages' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            Dashboard::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Widgets
    |--------------------------------------------------------------------------
    |
    | Like pages, widgets typically only need view permissions. Add widgets
    | to the exclude array if you don't want them to appear in your role
    | management interface.
    |
    */

    'widgets' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            AccountWidget::class,
            FilamentInfoWidget::class,
            // Personal: lo ve quien firma, no depende de un rol.
            MisFirmasPendientesTable::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Permissions
    |--------------------------------------------------------------------------
    |
    | Sometimes you need permissions that don't map to resources, pages, or
    | widgets. Define any custom permissions here and they'll be available
    | when editing roles in your application.
    |
    */

    'custom_permissions' => [
        // Opciones personales del menú de usuario: nadie las ve sin su permiso.
        'Menú de usuario' => [
            'description' => 'Opciones del menú de usuario (abajo a la izquierda). Configuraciones, Roles y Registro de actividad usan los permisos de sus pantallas.',
            'permissions' => PermisoMenuUsuario::etiquetas(),
        ],

        // Un permiso por pestaña de la página Seguridad del usuario.
        'Seguridad de usuarios' => [
            'description' => 'Cada permiso muestra su pestaña en Usuarios → Seguridad. Con uno basta para entrar a la página.',
            'entity' => UserResource::class,
            'permissions' => PermisoSeguridadUsuario::etiquetas(),
        ],

        'PDF firmados a mano' => [
            'description' => 'Subir el escaneo firmado en el módulo de origen de cada documento.',
            'permissions' => [
                'UploadSigned:PdfEquipo' => 'Subir PDF de equipo firmado a mano',
                'UploadSigned:PdfCelular' => 'Subir PDF de celular firmado a mano',
                'UploadSigned:PdfMovimiento' => 'Subir PDF de movimiento firmado a mano',
                'UploadSigned:PdfUsuarioExterno' => 'Subir PDF de usuario externo firmado a mano',
            ],
        ],

        'Cargadores de celular' => [
            'description' => 'Se gestionan desde la pestaña Cargadores del celular.',
            'entity' => CelularResource::class,
            'permissions' => [
                'ViewAny:AsigCargadorCel' => 'Ver cargadores asignados a celulares',
                'View:AsigCargadorCel' => 'Ver detalle de la asignación de cargador de celular',
                'Create:AsigCargadorCel' => 'Asignar cargadores a celulares',
                'Update:AsigCargadorCel' => 'Editar asignaciones de cargador de celular',
                'Delete:AsigCargadorCel' => 'Quitar cargadores de celulares',
                'DeleteAny:AsigCargadorCel' => 'Quitar cargadores de celulares (en bloque)',
                'Restore:AsigCargadorCel' => 'Restaurar asignaciones de cargador de celular',
                'RestoreAny:AsigCargadorCel' => 'Restaurar asignaciones de cargador de celular (en bloque)',
                'ForceDelete:AsigCargadorCel' => 'Eliminar permanentemente asignaciones de cargador de celular',
                'ForceDeleteAny:AsigCargadorCel' => 'Eliminar permanentemente asignaciones de cargador de celular (en bloque)',
                'Create:CargadorCel' => 'Registrar cargadores de celular',
                'Update:CargadorCel' => 'Editar cargadores de celular',
                'Delete:CargadorCel' => 'Eliminar cargadores de celular',
            ],
        ],

        'Firmantes' => [
            'description' => 'Se gestionan desde la pestaña Firmantes de cada documento.',
            'entity' => SolicitudFirmaResource::class,
            'permissions' => [
                'ViewAny:Firmante' => 'Ver firmantes',
                'View:Firmante' => 'Ver detalle de firmantes',
                'Create:Firmante' => 'Agregar firmantes',
                'Update:Firmante' => 'Editar firmantes',
                'Delete:Firmante' => 'Eliminar firmantes',
                'DeleteAny:Firmante' => 'Eliminar firmantes (en bloque)',
                'Restore:Firmante' => 'Restaurar firmantes',
                'RestoreAny:Firmante' => 'Restaurar firmantes (en bloque)',
                'ForceDelete:Firmante' => 'Eliminar firmantes permanentemente',
                'ForceDeleteAny:Firmante' => 'Eliminar firmantes permanentemente (en bloque)',
            ],
        ],

        'Cargos' => [
            'description' => 'Se gestionan desde Áreas → Cargos.',
            'entity' => AreaResource::class,
            'permissions' => [
                'ViewAny:Cargo' => 'Ver cargos',
                'View:Cargo' => 'Ver detalle de cargos',
                'Create:Cargo' => 'Crear cargos',
                'Update:Cargo' => 'Editar cargos',
                'Delete:Cargo' => 'Eliminar cargos',
                'DeleteAny:Cargo' => 'Eliminar cargos (en bloque)',
            ],
        ],

        'Software por cargo' => [
            'description' => 'Se gestiona desde el formulario de Cargo y desde la ficha de Software.',
            'entity' => SoftwareResource::class,
            'permissions' => [
                'ViewAny:SoftwareCargo' => 'Ver software por cargo',
                'Create:SoftwareCargo' => 'Agregar software a un cargo',
                'Update:SoftwareCargo' => 'Editar software por cargo',
                'Delete:SoftwareCargo' => 'Quitar software de un cargo',
                'DeleteAny:SoftwareCargo' => 'Quitar software de un cargo (en bloque)',
            ],
        ],

        'Azure AD y unidades compartidas' => [
            'description' => 'Se gestionan solo desde la ficha del usuario.',
            'entity' => UserResource::class,
            'permissions' => [
                'ViewAny:AzureAd' => 'Ver cuentas Azure AD',
                'View:AzureAd' => 'Ver detalle de cuentas Azure AD',
                'Create:AzureAd' => 'Registrar cuentas Azure AD',
                'Update:AzureAd' => 'Editar cuentas Azure AD',
                'Delete:AzureAd' => 'Eliminar cuentas Azure AD',
                'DeleteAny:AzureAd' => 'Eliminar cuentas Azure AD (en bloque)',
                'Restore:AzureAd' => 'Restaurar cuentas Azure AD',
                'RestoreAny:AzureAd' => 'Restaurar cuentas Azure AD (en bloque)',
                'ForceDelete:AzureAd' => 'Eliminar cuentas Azure AD permanentemente',
                'ForceDeleteAny:AzureAd' => 'Eliminar cuentas Azure AD permanentemente (en bloque)',
                'ViewAny:AccUdCompartida' => 'Ver unidades compartidas',
                'View:AccUdCompartida' => 'Ver detalle de unidades compartidas',
                'Create:AccUdCompartida' => 'Asignar unidades compartidas',
                'Update:AccUdCompartida' => 'Editar unidades compartidas',
                'Delete:AccUdCompartida' => 'Quitar unidades compartidas',
                'DeleteAny:AccUdCompartida' => 'Quitar unidades compartidas (en bloque)',
                'Restore:AccUdCompartida' => 'Restaurar unidades compartidas',
                'RestoreAny:AccUdCompartida' => 'Restaurar unidades compartidas (en bloque)',
                'ForceDelete:AccUdCompartida' => 'Eliminar unidades compartidas permanentemente',
                'ForceDeleteAny:AccUdCompartida' => 'Eliminar unidades compartidas permanentemente (en bloque)',
            ],
        ],

        'Niveles de acceso' => [
            'description' => 'Se gestionan desde el selector «Nivel de acceso» del formulario de acceso a sistema.',
            'entity' => AccesoSistemaResource::class,
            'permissions' => [
                'Create:NivelAcceso' => 'Crear niveles de acceso',
                'Update:NivelAcceso' => 'Editar niveles de acceso',
                'Delete:NivelAcceso' => 'Eliminar niveles de acceso',
            ],
        ],

        'Categorías de software' => [
            'description' => 'Se gestionan desde el formulario de software.',
            'entity' => SoftwareResource::class,
            'permissions' => [
                'Create:CategoriaSoftware' => 'Crear categorías de software',
                'Update:CategoriaSoftware' => 'Editar categorías de software',
                'Delete:CategoriaSoftware' => 'Eliminar categorías de software',
            ],
        ],

        'Máquinas virtuales y recursos VPN' => [
            'description' => 'Se gestionan desde el formulario de acceso virtual.',
            'entity' => AccesoVirtualResource::class,
            'permissions' => [
                'Create:Virtual' => 'Crear máquinas virtuales',
                'Update:Virtual' => 'Editar máquinas virtuales',
                'Delete:Virtual' => 'Eliminar máquinas virtuales',
                'Create:RecursoVpn' => 'Crear recursos VPN',
                'Update:RecursoVpn' => 'Editar recursos VPN',
                'Delete:RecursoVpn' => 'Eliminar recursos VPN',
            ],
        ],

        'Catálogos de hardware' => [
            'description' => 'Se gestionan desde los selectores del formulario de equipo.',
            'entity' => EquipoResource::class,
            'permissions' => [
                'Create:ModeloLaptop' => 'Crear modelos de laptop',
                'Update:ModeloLaptop' => 'Editar modelos de laptop',
                'Delete:ModeloLaptop' => 'Eliminar modelos de laptop',
                'Create:Microprocesador' => 'Crear microprocesadores',
                'Update:Microprocesador' => 'Editar microprocesadores',
                'Delete:Microprocesador' => 'Eliminar microprocesadores',
                'Create:MemoriaRam' => 'Crear memorias RAM',
                'Update:MemoriaRam' => 'Editar memorias RAM',
                'Delete:MemoriaRam' => 'Eliminar memorias RAM',
                'Create:TarjetaVideo' => 'Crear tarjetas de video',
                'Update:TarjetaVideo' => 'Editar tarjetas de video',
                'Delete:TarjetaVideo' => 'Eliminar tarjetas de video',
            ],
        ],

        'Descargas de informes' => [
            'description' => 'Descargar cada informe. Ver cada informe se asigna en sus páginas.',
            'entity' => InformesCluster::class,
            'permissions' => [
                'Export:InformePersonal' => 'Descargar informe de personal',
                'Export:InformeAltasBajas' => 'Descargar informe de altas y bajas',
                'Export:InformeMatrizPerfiles' => 'Descargar matriz de perfiles',
                'Export:InformeAccesos' => 'Descargar informe de accesos',
                'Export:InformeSoftwareLicencias' => 'Descargar informe de software y licencias',
                'Export:InformeEquipos' => 'Descargar informe de equipos',
                'Export:InformeCelulares' => 'Descargar informe de celulares',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Entity Discovery
    |--------------------------------------------------------------------------
    |
    | By default, Shield only looks for entities in your default Filament
    | panel. Enable these options if you're using multiple panels and want
    | Shield to discover entities across all of them.
    |
    */

    'discovery' => [
        'discover_all_resources' => false,
        'discover_all_widgets' => false,
        'discover_all_pages' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Role Policy
    |--------------------------------------------------------------------------
    |
    | Shield can automatically register a policy for role management itself.
    | This lets you control who can manage roles using Laravel's built-in
    | authorization system. Requires a RolePolicy class in your app.
    |
    */

    'register_role_policy' => true,

];
