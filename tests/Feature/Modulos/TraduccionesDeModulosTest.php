<?php

namespace Tests\Feature\Modulos;

use Tests\TestCase;

/**
 * Los módulos de packages/ arrancan después de los paquetes de vendor. Si sus traducciones
 * se registran tarde, el idioma queda en caché sin ellas y el panel sale en inglés.
 */
class TraduccionesDeModulosTest extends TestCase
{
    public function test_el_sistema_usa_espanol_por_defecto(): void
    {
        $this->assertSame('es', config('app.locale'));
        $this->assertSame('es', config('app.fallback_locale'));
    }

    public function test_apariencia_sale_en_espanol(): void
    {
        $this->assertSame('Fondo', __('Backdrop'));
        $this->assertSame('Marca y barras', __('Brand and bars'));
        $this->assertSame('Resaltado del ítem activo', __('Active item highlight'));
    }

    public function test_perfil_y_seguridad_sale_en_espanol(): void
    {
        $this->assertSame('Mi perfil', __('filament-breezy::default.profile.my_profile'));
        $this->assertSame('Intentar de nuevo', __('filament-breezy::default.reset_password.notification_error_link_text'));
    }

    public function test_perfil_y_seguridad_solo_tiene_espanol_e_ingles(): void
    {
        $idiomas = array_map('basename', glob(base_path('packages/Perfil-y-Seguridad/resources/lang/*'), GLOB_ONLYDIR));

        $this->assertSame(['en', 'es'], $idiomas);
    }

    public function test_roles_y_permisos_sale_en_espanol(): void
    {
        $this->assertSame('Roles', __('filament-shield::filament-shield.nav.role.label'));
    }
}
