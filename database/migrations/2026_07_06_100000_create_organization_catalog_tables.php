<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id('id_area');
            $table->string('area', 100)->unique();
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('cargos', function (Blueprint $table) {
            $table->id('id_cargo');
            $table->foreignId('area_id')->nullable()->constrained('areas', 'id_area')->restrictOnDelete();
            $table->string('cargo', 150);
            $table->text('descripcion')->nullable();
            $table->timestamps();

            // El mismo nombre puede existir en áreas distintas («Consultor» en Marketing y en Inversiones).
            $table->unique(['area_id', 'cargo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargos');
        Schema::dropIfExists('areas');
    }
};
