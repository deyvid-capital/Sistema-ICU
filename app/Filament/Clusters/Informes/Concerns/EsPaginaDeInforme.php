<?php

namespace App\Filament\Clusters\Informes\Concerns;

use App\Filament\Clusters\Informes\Tablas\TablaDeInforme;
use Livewire\Attributes\Url;

/**
 * Página de informe del Centro de Informes: cabecera «Para qué sirve / Qué
 * hacer» y una o varias tablas de solo lectura (una por pestaña). Solo se monta
 * la tabla de la pestaña activa, y cada tabla hereda el permiso de la página.
 *
 * `?casos=` (lo pone el botón «Ver casos» del panel de control) abre el
 * informe con un atajo de filtros ya aplicado; si no se indica pestaña, abre
 * la primera que tenga casos.
 */
trait EsPaginaDeInforme
{
    #[Url]
    public ?string $pestana = null;

    #[Url]
    public ?string $casos = null;

    abstract public static function descripcion(): string;

    abstract public static function queHacer(): string;

    /**
     * @return array<string, class-string<TablaDeInforme>>
     */
    abstract public static function tablas(): array;

    public static function nombreDelInforme(): string
    {
        return (string) static::$title;
    }

    public function getView(): string
    {
        return 'filament.informes.pagina-informe';
    }

    public static function urlDeCasos(string $casos, ?string $pestana = null): string
    {
        return static::getUrl(array_filter(['casos' => $casos, 'pestana' => $pestana]));
    }

    /**
     * El valor llega del navegador: una pestaña desconocida vuelve a la primera.
     */
    public function pestanaActiva(): string
    {
        $tablas = static::tablas();

        if ($this->pestana !== null && array_key_exists($this->pestana, $tablas)) {
            return $this->pestana;
        }

        foreach ($this->insigniasDeCasos() as $clave => $cantidad) {
            if ($cantidad > 0) {
                return $clave;
            }
        }

        return array_key_first($tablas);
    }

    /**
     * @return array<string, int>
     */
    protected function insigniasDeCasos(): array
    {
        if (blank($this->casos)) {
            return [];
        }

        $insignias = [];

        foreach (static::tablas() as $clave => $tabla) {
            $cantidad = $tabla::contarCasos($this->casos);

            if ($cantidad !== null) {
                $insignias[$clave] = $cantidad;
            }
        }

        return $insignias;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $activa = $this->pestanaActiva();

        return [
            'activa' => $activa,
            'componente' => static::tablas()[$activa],
            'tablas' => static::tablas(),
            'casos' => $this->casos,
            'insignias' => $this->insigniasDeCasos(),
            'descripcion' => static::descripcion(),
            'queHacer' => static::queHacer(),
        ];
    }
}
