<?php

namespace CapitalSafi\Apariencia\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AparienciaActualizada
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  'global'|'personal'  $alcance
     * @param  array<string, mixed>  $antes
     * @param  array<string, mixed>  $despues
     * @param  array{subidos: array<string, string>, eliminados: array<string, string>}  $archivos
     * @param  'guardado'|'restablecido'  $accion
     */
    public function __construct(
        public string $alcance,
        public array $antes,
        public array $despues,
        public array $archivos,
        public string $accion,
    ) {}
}
