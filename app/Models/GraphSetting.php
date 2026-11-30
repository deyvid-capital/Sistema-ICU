<?php

namespace App\Models;

use App\Enums\ModoCredencialGraph;
use Illuminate\Database\Eloquent\Model;

/**
 * Conexión de solo lectura con Microsoft Graph. Siempre se trabaja sobre la
 * primera fila, igual que {@see MailSetting}.
 */
class GraphSetting extends Model
{
    protected $fillable = [
        'activo',
        'tenant_id',
        'client_id',
        'dominio',
        'modo_credencial',
        'certificado_ruta',
        'certificado_nombre',
        'certificado_huella',
        'certificado_vence_en',
        'certificado_password',
        'client_secret',
        'ultima_prueba_en',
        'ultima_prueba_ok',
        'ultima_prueba_mensaje',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'certificado_password',
        'client_secret',
        'certificado_ruta',
    ];

    /**
     * Atributos que nunca deben llegar a la auditoría.
     *
     * @var list<string>
     */
    public const SECRETOS = ['certificado_password', 'client_secret', 'certificado_ruta'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'modo_credencial' => ModoCredencialGraph::class,
            'certificado_vence_en' => 'datetime',
            'certificado_password' => 'encrypted',
            'client_secret' => 'encrypted',
            'ultima_prueba_en' => 'datetime',
            'ultima_prueba_ok' => 'boolean',
        ];
    }

    public static function actual(): self
    {
        return static::query()->first() ?? new static([
            'activo' => false,
            'dominio' => 'capitalsafi.com',
            'modo_credencial' => ModoCredencialGraph::Certificado,
        ]);
    }

    public function tieneSecreto(): bool
    {
        return filled($this->getAttributes()['client_secret'] ?? null);
    }

    public function tieneCertificado(): bool
    {
        return filled($this->certificado_ruta);
    }

    public function tienePasswordCertificado(): bool
    {
        return filled($this->getAttributes()['certificado_password'] ?? null);
    }

    public function certificadoVigente(): bool
    {
        return $this->tieneCertificado()
            && ($this->certificado_vence_en === null || $this->certificado_vence_en->isFuture());
    }

    /**
     * Huella abreviada para mostrar: «ABCD…1234».
     */
    public function huellaCorta(): ?string
    {
        $huella = $this->certificado_huella;

        if (blank($huella)) {
            return null;
        }

        return substr($huella, 0, 4).'…'.substr($huella, -4);
    }
}
