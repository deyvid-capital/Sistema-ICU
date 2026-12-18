<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Los módulos internos de `packages/` no dependen del código de la aplicación:
 * el sistema se conecta con ellos por sus contratos y su configuración. Antes
 * lo garantizaba que fueran paquetes Composer aparte; ahora lo vigila esta prueba.
 */
class ModulosSinDependenciaDeAppTest extends TestCase
{
    /**
     * Carpetas de cada módulo que no pueden usar `App\`. Las pruebas sí pueden
     * (la guía, por ejemplo, prueba contra el usuario real del sistema).
     *
     * @var list<string>
     */
    private const CARPETAS = ['src', 'resources'];

    public function test_ningun_modulo_importa_clases_de_la_aplicacion(): void
    {
        $modulos = glob(dirname(__DIR__, 2).'/packages/*', GLOB_ONLYDIR) ?: [];
        $modulos = array_filter($modulos, fn (string $ruta): bool => basename($ruta) !== 'capitalsafi');

        $this->assertNotEmpty($modulos, 'No se encontraron módulos en packages/.');

        $infracciones = [];

        foreach ($modulos as $modulo) {
            foreach (self::CARPETAS as $carpeta) {
                foreach ($this->archivosPhp("{$modulo}/{$carpeta}") as $archivo) {
                    foreach (file($archivo->getPathname()) ?: [] as $numero => $linea) {
                        if (preg_match('/^\s*use\s+\\\\?App\\\\/', $linea) === 1) {
                            $infracciones[] = str_replace(dirname(__DIR__, 2).'/', '', $archivo->getPathname()).':'.($numero + 1);
                        }
                    }
                }
            }
        }

        $this->assertSame([], $infracciones, 'Un módulo de packages/ importa clases de App\\.');
    }

    /**
     * @return iterable<SplFileInfo>
     */
    private function archivosPhp(string $carpeta): iterable
    {
        if (! is_dir($carpeta)) {
            return [];
        }

        $archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($carpeta, RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($archivos as $archivo) {
            if ($archivo->isFile() && $archivo->getExtension() === 'php') {
                yield $archivo;
            }
        }
    }
}
