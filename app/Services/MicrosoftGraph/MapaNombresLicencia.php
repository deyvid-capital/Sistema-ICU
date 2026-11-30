<?php

namespace App\Services\MicrosoftGraph;

/**
 * Traduce `skuPartNumber` (ENTERPRISEPACK) al nombre que ICU muestra
 * (Office 365 E3). Los datos viven en database/data/microsoft-sku-nombres.php.
 */
class MapaNombresLicencia
{
    /**
     * @var array<string, list<string>>|null
     */
    private ?array $mapa = null;

    /**
     * @param  array<string, list<string>>|null  $mapa  Solo para pruebas.
     */
    public function __construct(?array $mapa = null)
    {
        $this->mapa = $mapa;
    }

    /**
     * Nombre inicial; si el SKU no es conocido, el propio código técnico.
     */
    public function nombre(string $skuPartNumber): string
    {
        return $this->nombres($skuPartNumber)[0] ?? $skuPartNumber;
    }

    public function conoce(string $skuPartNumber): bool
    {
        return $this->nombres($skuPartNumber) !== [];
    }

    /**
     * Todos los nombres con los que ese SKU puede existir ya en ICU.
     *
     * @return list<string>
     */
    public function nombres(string $skuPartNumber): array
    {
        $mapa = $this->mapa();

        if (isset($mapa[$skuPartNumber])) {
            return $mapa[$skuPartNumber];
        }

        foreach ($mapa as $clave => $nombres) {
            if (strcasecmp($clave, $skuPartNumber) === 0) {
                return $nombres;
            }
        }

        return [];
    }

    /**
     * @return array<string, list<string>>
     */
    private function mapa(): array
    {
        return $this->mapa ??= require database_path('data/microsoft-sku-nombres.php');
    }
}
