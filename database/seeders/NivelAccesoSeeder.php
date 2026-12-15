<?php

namespace Database\Seeders;

use App\Models\NivelAcceso;
use Illuminate\Database\Seeder;

/**
 * Carga los niveles de acceso iniciales. Es idempotente: no duplica ni pisa los
 * que se hayan creado o editado desde el panel.
 */
class NivelAccesoSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    public const NIVELES = [
        'Usuario',
        'Usuario Estándar',
        'Miembro',
        'Consultas',
        'Producción',
        'Contingencia',
        'Facturación',
        'Ventanilla Única',
        'Administrador',
        'Administrador Global',
        'Propietario',
        'Soporte HelpDesk',
        'Authentication Administrador',
        'Authentication Policy Administrador',
        'User Administrador',
        'Exchange Administrador',
        'Helpdesk Administrador',
        'Intune Administrador',
        'Power Platform Administrador',
        'SharePoint Administrador',
        'Teams Administrador',
        'Windows 365 Administrador',
        'Global Reader',
        'Groups Administrador',
        'Guest Inviter',
        'Fabric Administrator',
        'Usuario Externo',
    ];

    public function run(): void
    {
        foreach (self::NIVELES as $nombre) {
            NivelAcceso::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
