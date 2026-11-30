<?php

namespace App\Services\MicrosoftGraph;

use App\Models\User;

/**
 * Busca la ficha de ICU de una cuenta de Microsoft: primero por el
 * `graph_user_id` ya guardado, después por correo y, si `mail` viene vacío,
 * por el `userPrincipalName`. Nunca crea ni modifica usuarios.
 */
class EmparejarUsuarioGraph
{
    /**
     * @param  array<string, mixed>  $cuenta  Usuario tal como lo devuelve Graph.
     * @return array{usuario: ?User, conflicto: bool}
     */
    public function emparejar(array $cuenta): array
    {
        $graphId = (string) ($cuenta['id'] ?? '');

        if ($graphId !== '') {
            $porId = User::query()->where('graph_user_id', $graphId)->first();

            if ($porId !== null) {
                return ['usuario' => $porId, 'conflicto' => false];
            }
        }

        $correo = $this->correo($cuenta);

        if ($correo === null) {
            return ['usuario' => null, 'conflicto' => false];
        }

        $porCorreo = User::query()
            ->whereRaw('lower(email) = ?', [$correo])
            ->first();

        if ($porCorreo === null) {
            return ['usuario' => null, 'conflicto' => false];
        }

        if (filled($porCorreo->graph_user_id) && $porCorreo->graph_user_id !== $graphId) {
            return ['usuario' => $porCorreo, 'conflicto' => true];
        }

        return ['usuario' => $porCorreo, 'conflicto' => false];
    }

    /**
     * @param  array<string, mixed>  $cuenta
     */
    public function correo(array $cuenta): ?string
    {
        $mail = trim((string) ($cuenta['mail'] ?? ''));

        if ($mail === '') {
            $mail = trim((string) ($cuenta['userPrincipalName'] ?? ''));
        }

        return $mail === '' ? null : strtolower($mail);
    }
}
