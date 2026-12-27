<?php

namespace Tests\Support;

use nsql\database\Config;
use nsql\database\Nsql;
use PHPUnit\Framework\TestCase;

/**
 * MySQL entegrasyon testleri için ortak kurulum.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected ?Nsql $db = null;

    public static function query_cache_suite(): bool
    {
        $flag = getenv('NSQL_TEST_QUERY_CACHE');

        return $flag !== false && filter_var($flag, FILTER_VALIDATE_BOOLEAN);
    }

    protected function setUp(): void
    {
        Config::set_environment('testing');
        Config::set_project_root(dirname(__DIR__, 2));
        Config::set('query_cache_enabled', self::query_cache_suite());

        $this->db = new Nsql(
            host: (string) Config::get('db_host', 'localhost'),
            db: TestDatabaseGuard::require_test_database((string) Config::get('db_name')),
            user: (string) Config::get('db_user', 'root'),
            pass: (string) Config::get('db_pass', '')
        );
    }

    protected function tearDown(): void
    {
        // Döngüsel referanslar yıkıcıyı GC'ye bırakabilir; bağlantı havuza hemen iade edilir.
        if ($this->db !== null) {
            (fn () => $this->disconnect())->call($this->db);
        }
        $this->db = null;
    }
}
