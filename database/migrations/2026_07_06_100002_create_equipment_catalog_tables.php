<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modelos_laptops', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->timestamps();
        });

        Schema::create('microprocesadores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_micro', 100)->unique();
            $table->timestamps();
        });

        Schema::create('memorias_ram', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_ram', 50)->unique();
            $table->timestamps();
        });

        Schema::create('tarjetas_video', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_gpu', 100)->unique();
            $table->timestamps();
        });

        Schema::create('recibos_equipos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('url', 500)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('equipos', function (Blueprint $table) {
            $table->string('service_tag', 50)->primary();
            $table->foreignId('modelo_id')->constrained('modelos_laptops')->restrictOnDelete();
            $table->foreignId('microprocesador_id')->constrained('microprocesadores')->restrictOnDelete();
            $table->string('disco_duro', 50)->nullable();
            $table->foreignId('ram_id')->constrained('memorias_ram')->restrictOnDelete();
            // Opcional: hay equipos sin tarjeta de video (iPad).
            $table->foreignId('gpu_id')->nullable()->constrained('tarjetas_video')->restrictOnDelete();
            $table->foreignId('recibo_equipo_id')->nullable()->constrained('recibos_equipos')->restrictOnDelete();
            $table->string('proveedor', 100)->nullable();
            $table->date('inicio_garantia')->nullable();
            $table->date('venc_garantia')->nullable();
            $table->string('nombre_equipo', 50)->default('BOCS');
            $table->boolean('bloqueo_bios')->default(true);
            $table->string('codigo_activo', 100)->nullable()->unique();
            $table->string('so', 50)->default('Windows 11 PRO');
            $table->string('licencia_so', 50)->nullable();
            $table->boolean('etiquetado')->default(false);
            $table->boolean('usuario_admin')->nullable();
            $table->boolean('litigation_hold')->default(false);
            $table->boolean('bitlocker')->default(false);
            $table->string('estado', 50)->default('sin asignar');
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cargadores', function (Blueprint $table) {
            $table->string('serial', 50)->primary();
            $table->string('marca', 100)->nullable();
            $table->string('modelo', 100)->nullable();
            $table->string('estado', 50)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('asignaciones_cargadores', function (Blueprint $table) {
            $table->id();
            $table->string('serial_cargador', 50);
            $table->string('service_tag', 50);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('serial_cargador')->references('serial')->on('cargadores')->restrictOnDelete();
            $table->foreign('service_tag')->references('service_tag')->on('equipos')->restrictOnDelete();
        });

        // Historial permitido: solo una asignación activa por cargador/equipo.
        DB::statement('
            CREATE UNIQUE INDEX asignaciones_cargadores_serial_activo_unique
            ON asignaciones_cargadores (serial_cargador)
            WHERE deleted_at IS NULL AND fecha_fin IS NULL
        ');

        DB::statement('
            CREATE UNIQUE INDEX asignaciones_cargadores_equipo_activo_unique
            ON asignaciones_cargadores (service_tag)
            WHERE deleted_at IS NULL AND fecha_fin IS NULL
        ');

        Schema::create('mantenimientos_equipos', function (Blueprint $table) {
            $table->id();
            $table->string('service_tag', 50)->index();
            $table->date('fecha_soporte');
            $table->string('cap_antes', 500)->nullable();
            $table->string('cap_despues', 500)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('service_tag')->references('service_tag')->on('equipos')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenimientos_equipos');
        Schema::dropIfExists('asignaciones_cargadores');
        Schema::dropIfExists('cargadores');
        Schema::dropIfExists('equipos');
        Schema::dropIfExists('recibos_equipos');
        Schema::dropIfExists('tarjetas_video');
        Schema::dropIfExists('memorias_ram');
        Schema::dropIfExists('microprocesadores');
        Schema::dropIfExists('modelos_laptops');
    }
};
