<?php

namespace App\Filament\Resources\Concerns;

use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Validation\ValidationException;

/**
 * Para las páginas de crear y editar entregas y recepciones: corre la operación
 * del gestor y muestra sus errores bajo el campo que corresponde o, si el error
 * no es de un campo del formulario, como aviso.
 */
trait UsaGestorAsignaciones
{
    /**
     * @template T
     *
     * @param  Closure(): T  $operacion
     * @return T
     */
    protected function conValidacionDelGestor(Closure $operacion): mixed
    {
        try {
            return $operacion();
        } catch (ValidationException $exception) {
            $campos = array_keys($this->data ?? []);
            $deCampo = [];

            foreach ($exception->errors() as $campo => $mensajes) {
                if (in_array($campo, $campos, true)) {
                    $deCampo["data.{$campo}"] = $mensajes;

                    continue;
                }

                Notification::make()
                    ->danger()
                    ->title('No se pudo guardar')
                    ->body(implode(' ', $mensajes))
                    ->persistent()
                    ->send();
            }

            if ($deCampo === []) {
                throw new Halt;
            }

            throw ValidationException::withMessages($deCampo);
        }
    }
}
