<?php

namespace Tests\Feature\Console\Commands;

use Illuminate\Support\Str;
use Tests\TestCase;

class EnsureDatabaseExistsTest extends TestCase
{
    private string $databasePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databasePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'foodsama-'.Str::uuid().'.sqlite';
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->databasePath,
        ]);
    }

    protected function tearDown(): void
    {
        if (is_file($this->databasePath)) {
            unlink($this->databasePath);
        }

        parent::tearDown();
    }

    public function test_does_not_create_a_sqlite_database(): void
    {
        $this->artisan('db:ensure')->assertExitCode(1);

        $this->assertFileDoesNotExist($this->databasePath);
    }
}
