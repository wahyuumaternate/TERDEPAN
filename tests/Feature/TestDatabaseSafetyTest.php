<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Penjaga agar test (yang memakai RefreshDatabase) tidak pernah berjalan di
 * database pengembangan. Tanpa DB_DATABASE di phpunit.xml, test akan memakai
 * nilai .env (terdepan_db) dan mengosongkannya.
 */
class TestDatabaseSafetyTest extends TestCase
{
    public function test_test_suite_uses_dedicated_test_database(): void
    {
        $connection = config('database.default');

        $this->assertSame('terdepan_test', config("database.connections.{$connection}.database"));
    }
}
