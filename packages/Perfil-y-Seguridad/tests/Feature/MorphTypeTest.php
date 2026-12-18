<?php

namespace CapitalSafi\Breezy\Tests\Feature;

use CapitalSafi\Breezy\Models\BreezySession;
use CapitalSafi\Breezy\Support\MorphType;
use CapitalSafi\Breezy\Tests\Fixtures\TestUser;
use CapitalSafi\Breezy\Tests\Fixtures\UuidUser;
use CapitalSafi\Breezy\Tests\TestCase;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;

class MorphTypeTest extends TestCase
{
    #[Test]
    public function package_stubs_create_integer_morphs(): void
    {
        $this->createUsersTable(uuid: false);
        $this->runBreezyMigrationStubs('morphs');

        $this->assertSame('integer', Schema::getColumnType('breezy_sessions', 'authenticatable_id'));
        $this->assertSame('integer', Schema::getColumnType('passkeys', 'authenticatable_id'));
        $this->assertTrue(Schema::hasTable('breezy_sessions'));
        $this->assertTrue(Schema::hasTable('passkeys'));

        $user = TestUser::query()->create([
            'name' => 'Int User',
            'email' => 'int@example.com',
            'password' => bcrypt('password'),
        ]);

        $session = new BreezySession;
        $session->authenticatable()->associate($user);
        $session->panel_id = 'admin';
        $session->two_factor_secret = 'secret';
        $session->save();

        $this->assertDatabaseHas('breezy_sessions', [
            'authenticatable_type' => $user->getMorphClass(),
            'authenticatable_id' => $user->id,
            'panel_id' => 'admin',
        ]);
    }

    #[Test]
    public function package_stubs_create_uuid_morphs(): void
    {
        $this->createUsersTable(uuid: true);
        $this->runBreezyMigrationStubs('uuidMorphs');

        $this->assertNotSame('integer', Schema::getColumnType('breezy_sessions', 'authenticatable_id'));
        $this->assertNotSame('integer', Schema::getColumnType('passkeys', 'authenticatable_id'));

        $user = UuidUser::query()->create([
            'name' => 'Uuid User',
            'email' => 'uuid@example.com',
            'password' => bcrypt('password'),
        ]);

        $session = new BreezySession;
        $session->authenticatable()->associate($user);
        $session->panel_id = 'admin';
        $session->two_factor_secret = 'secret';
        $session->save();

        $this->assertDatabaseHas('breezy_sessions', [
            'authenticatable_type' => $user->getMorphClass(),
            'authenticatable_id' => $user->id,
            'panel_id' => 'admin',
        ]);
        $this->assertIsString($user->id);
        $this->assertSame(36, strlen((string) $user->id));
    }

    #[Test]
    public function morph_type_rejects_unknown_values(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('breezy.morph_type must be one of');

        MorphType::resolve('uuid');
    }

    /**
     * Ejecuta los stubs reales del paquete (no una copia de su lógica).
     */
    protected function runBreezyMigrationStubs(string $morphType): void
    {
        config(['breezy.morph_type' => $morphType]);

        $base = dirname(__DIR__, 2).'/database/migrations';

        foreach ([
            'create_breezy_sessions_table.php.stub',
            'alter_breezy_sessions_table.php.stub',
            'create_passkeys_table.php.stub',
        ] as $stub) {
            $migration = require $base.'/'.$stub;
            $migration->up();
        }

        // alter quita columnas legacy; comprobar que authenticatable sigue.
        $this->assertTrue(Schema::hasColumns('breezy_sessions', [
            'authenticatable_type',
            'authenticatable_id',
            'two_factor_secret',
        ]));
        $this->assertFalse(Schema::hasColumn('breezy_sessions', 'guard'));
    }
}
