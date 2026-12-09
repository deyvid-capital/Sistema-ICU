<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Entregas y recepciones como único flujo de equipos y celulares.
 *
 * La asignación queda como registro interno: la entrega la abre (fecha_inicio =
 * fecha de la entrega) y la recepción la cierra (fecha_fin = fecha de la
 * recepción). Equipos y celulares pasan a tener la misma estructura, sin
 * papelera, y la base de datos impide los errores que antes solo evitaba el
 * formulario: dos asignaciones activas del mismo dispositivo, más de una
 * entrega o recepción por asignación y fechas invertidas.
 *
 * Los registros existentes eran de prueba y se eliminan.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const DOCUMENTOS = [
        'App\\Models\\EntregaEquipo',
        'App\\Models\\RecepcionEquipo',
        'App\\Models\\EntregaCelular',
        'App\\Models\\RecepcionCelular',
    ];

    public function up(): void
    {
        $this->eliminarDatosDePrueba();

        Schema::table('asignaciones_equipos', function (Blueprint $table) {
            $table->dropColumn(['motivo', 'observaciones', 'deleted_at']);
        });

        Schema::table('entregas_equipos', function (Blueprint $table) {
            $table->dropForeign(['asignacion_id']);
            $table->dropColumn(['mouse', 'cooler', 'audifonos', 'deleted_at']);
        });

        Schema::table('entregas_equipos', function (Blueprint $table) {
            $table->string('numero', 20)->nullable(false)->change();
            $table->json('accesorios')->default('[]')->after('fecha');
            $table->foreign('asignacion_id')->references('id')->on('asignaciones_equipos')->restrictOnDelete();
            $table->unique('asignacion_id');
        });

        Schema::table('recepciones_equipos', function (Blueprint $table) {
            $table->dropForeign(['asignacion_id']);
            $table->dropColumn('deleted_at');
        });

        Schema::table('recepciones_equipos', function (Blueprint $table) {
            $table->json('accesorios')->default('[]')->after('fecha');
            $table->string('origen', 30)->default('manual')->after('accesorios');
            $table->foreign('asignacion_id')->references('id')->on('asignaciones_equipos')->restrictOnDelete();
            $table->unique('asignacion_id');
        });

        Schema::table('asignaciones_celulares', function (Blueprint $table) {
            $table->renameColumn('fecha_ini', 'fecha_inicio');
        });

        Schema::table('asignaciones_celulares', function (Blueprint $table) {
            $table->date('fecha_inicio')->nullable(false)->change();
        });

        foreach (['entregas_celulares', 'recepciones_celulares'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropForeign(['asignacion_cel_id']);
                $table->renameColumn('asignacion_cel_id', 'asignacion_id');
            });

            Schema::table($tabla, function (Blueprint $table) {
                $table->foreign('asignacion_id')->references('id')->on('asignaciones_celulares')->restrictOnDelete();
                $table->unique('asignacion_id');
                $table->unique('numero');
            });
        }

        Schema::table('recepciones_celulares', function (Blueprint $table) {
            $table->date('fecha')->nullable(false)->change();
            $table->string('origen', 30)->default('manual')->after('fecha');
        });

        foreach (['asignaciones_equipos' => 'service_tag', 'asignaciones_celulares' => 'celular_id'] as $tabla => $dispositivo) {
            DB::statement("ALTER TABLE {$tabla} ADD CONSTRAINT {$tabla}_fechas_check CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)");
            DB::statement("CREATE UNIQUE INDEX {$tabla}_activa_unique ON {$tabla} ({$dispositivo}) WHERE fecha_fin IS NULL");
        }
    }

    public function down(): void
    {
        foreach (['asignaciones_equipos', 'asignaciones_celulares'] as $tabla) {
            DB::statement("DROP INDEX IF EXISTS {$tabla}_activa_unique");
            DB::statement("ALTER TABLE {$tabla} DROP CONSTRAINT IF EXISTS {$tabla}_fechas_check");
        }

        Schema::table('recepciones_celulares', function (Blueprint $table) {
            $table->dropColumn('origen');
            $table->date('fecha')->nullable()->change();
        });

        foreach (['entregas_celulares', 'recepciones_celulares'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropUnique(['numero']);
                $table->dropUnique(['asignacion_id']);
                $table->dropForeign(['asignacion_id']);
                $table->renameColumn('asignacion_id', 'asignacion_cel_id');
            });

            Schema::table($tabla, function (Blueprint $table) {
                $table->foreign('asignacion_cel_id')->references('id')->on('asignaciones_celulares')->restrictOnDelete();
            });
        }

        Schema::table('asignaciones_celulares', function (Blueprint $table) {
            $table->date('fecha_inicio')->nullable()->change();
        });

        Schema::table('asignaciones_celulares', function (Blueprint $table) {
            $table->renameColumn('fecha_inicio', 'fecha_ini');
        });

        Schema::table('recepciones_equipos', function (Blueprint $table) {
            $table->dropUnique(['asignacion_id']);
            $table->dropForeign(['asignacion_id']);
            $table->dropColumn(['accesorios', 'origen']);
            $table->softDeletes();
        });

        Schema::table('recepciones_equipos', function (Blueprint $table) {
            $table->foreign('asignacion_id')->references('id')->on('asignaciones_equipos')->cascadeOnDelete();
        });

        Schema::table('entregas_equipos', function (Blueprint $table) {
            $table->dropUnique(['asignacion_id']);
            $table->dropForeign(['asignacion_id']);
            $table->dropColumn('accesorios');
            $table->string('numero', 20)->nullable()->change();
            $table->boolean('mouse')->default(false);
            $table->boolean('cooler')->default(false);
            $table->boolean('audifonos')->default(false);
            $table->softDeletes();
        });

        Schema::table('entregas_equipos', function (Blueprint $table) {
            $table->foreign('asignacion_id')->references('id')->on('asignaciones_equipos')->cascadeOnDelete();
        });

        Schema::table('asignaciones_equipos', function (Blueprint $table) {
            $table->text('motivo')->nullable();
            $table->text('observaciones')->nullable();
            $table->softDeletes();
        });
    }

    /**
     * Borra las asignaciones, entregas y recepciones con sus PDF y firmantes, y
     * devuelve al inventario los equipos que quedaban como «Asignado».
     */
    private function eliminarDatosDePrueba(): void
    {
        $pdfsEquipo = DB::table('pdf_equipos')->whereIn('documento_type', self::DOCUMENTOS)->pluck('id');
        $pdfsCelular = DB::table('pdf_celulares')->whereIn('documento_type', self::DOCUMENTOS)->pluck('id');

        DB::table('solicitud_firma_documentos')
            ->where(fn ($query) => $query
                ->where(fn ($q) => $q->where('origen_type', 'App\\Models\\PdfEquipo')->whereIn('origen_id', $pdfsEquipo))
                ->orWhere(fn ($q) => $q->where('origen_type', 'App\\Models\\PdfCelular')->whereIn('origen_id', $pdfsCelular)))
            ->update(['origen_type' => null, 'origen_id' => null]);

        DB::table('pdf_equipos')->whereIn('id', $pdfsEquipo)->delete();
        DB::table('pdf_celulares')->whereIn('id', $pdfsCelular)->delete();
        DB::table('firmantes')->whereIn('documento_type', self::DOCUMENTOS)->delete();

        foreach (['recepciones_equipos', 'entregas_equipos', 'asignaciones_equipos', 'recepciones_celulares', 'entregas_celulares', 'asignaciones_celulares'] as $tabla) {
            DB::table($tabla)->delete();
        }

        DB::table('equipos')->where('estado', 'asignado')->update(['estado' => 'sin asignar']);
    }
};
