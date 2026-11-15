<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El paquete original guardaba user_id como entero, lo que rompe con usuarios
 * UUID/ULID: cada request consultaba studio_user_preferences con un UUID, la
 * consulta fallaba en silencio y en PostgreSQL dejaba abortada la transacción.
 *
 * Como texto sirve para IDs numéricos, UUID y ULID. PostgreSQL no convierte
 * entero a uuid/texto con un ALTER directo en todos los casos, así que la
 * columna se recrea conservando los valores existentes.
 */
return new class extends Migration
{
    /**
     * Tabla => [nombre del índice original, ¿es único?]
     *
     * @var array<string, array{0: string, 1: bool}>
     */
    protected array $tablas = [
        'studio_user_preferences' => ['studio_user_preferences_user_id_unique', true],
        'studio_profiles' => ['studio_profiles_user_id_index', false],
    ];

    public function up(): void
    {
        foreach ($this->tablas as $tabla => [$indice, $unico]) {
            if (in_array(Schema::getColumnType($tabla, 'user_id'), ['varchar', 'string', 'text'], true)) {
                continue;
            }

            Schema::table($tabla, function (Blueprint $table) use ($indice, $unico): void {
                $unico ? $table->dropUnique($indice) : $table->dropIndex($indice);
                $table->renameColumn('user_id', 'user_id_anterior');
            });

            Schema::table($tabla, function (Blueprint $table): void {
                $table->string('user_id', 64)->nullable();
            });

            DB::table($tabla)->update(['user_id' => DB::raw($this->comoTexto('user_id_anterior'))]);

            Schema::table($tabla, function (Blueprint $table) use ($unico): void {
                $table->dropColumn('user_id_anterior');
                $unico ? $table->unique('user_id') : $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        // Volver a entero perdería los IDs UUID/ULID, así que no se revierte.
    }

    protected function comoTexto(string $columna): string
    {
        $tipo = DB::connection()->getDriverName() === 'mysql' ? 'CHAR(64)' : 'VARCHAR(64)';

        return "CAST({$columna} AS {$tipo})";
    }
};
