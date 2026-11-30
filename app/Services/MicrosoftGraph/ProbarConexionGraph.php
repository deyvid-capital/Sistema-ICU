<?php

namespace App\Services\MicrosoftGraph;

use App\Exceptions\MicrosoftGraph\GraphException;

/**
 * Pide un token con la conexión indicada y revisa qué permisos de aplicación
 * trae. No lee ni escribe licencias ni usuarios.
 */
class ProbarConexionGraph
{
    /**
     * Permisos de solo lectura que necesita la sincronización.
     *
     * @var list<string>
     */
    public const PERMISOS_REQUERIDOS = ['LicenseAssignment.Read.All', 'User.Read.All'];

    /**
     * Permisos de escritura que nunca deberían estar concedidos.
     *
     * @var list<string>
     */
    public const PERMISOS_DE_ESCRITURA = ['User.ReadWrite.All', 'Directory.ReadWrite.All', 'Organization.ReadWrite.All', 'LicenseAssignment.ReadWrite.All'];

    public function __construct(private readonly GraphTokenProvider $tokens) {}

    /**
     * @return array{ok: bool, mensaje: string, roles: list<string>}
     */
    public function probar(ConexionGraph $conexion): array
    {
        try {
            $token = $this->tokens->token($conexion, renovar: true);
        } catch (GraphException $exception) {
            return ['ok' => false, 'mensaje' => $exception->getMessage(), 'roles' => []];
        } finally {
            $this->tokens->olvidar();
        }

        $roles = $this->tokens->roles($token);
        $tieneDirectorio = in_array('Directory.Read.All', $roles, true);
        $faltan = array_values(array_filter(
            self::PERMISOS_REQUERIDOS,
            fn (string $permiso): bool => ! in_array($permiso, $roles, true) && ! $tieneDirectorio,
        ));
        $escritura = array_values(array_intersect(self::PERMISOS_DE_ESCRITURA, $roles));

        if ($faltan !== []) {
            return [
                'ok' => false,
                'mensaje' => 'Se obtuvo el token, pero faltan permisos: '.implode(', ', $faltan).'. Pide el consentimiento de un administrador de Microsoft.',
                'roles' => $roles,
            ];
        }

        $mensaje = 'Token obtenido. Permisos: '.implode(', ', $roles).'.';

        if ($escritura !== []) {
            $mensaje .= ' Atención: la aplicación tiene permisos de escritura ('.implode(', ', $escritura).') que ICU no necesita; conviene retirarlos.';
        }

        return ['ok' => true, 'mensaje' => $mensaje, 'roles' => $roles];
    }
}
