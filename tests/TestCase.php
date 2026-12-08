<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private static ?\PDO $testDatabaseLockConnection = null;

    protected function setUp(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? getenv('DB_CONNECTION');
        $database = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE');
        $databaseUrl = $_ENV['DB_URL'] ?? $_SERVER['DB_URL'] ?? getenv('DB_URL');

        if ($connection !== 'mysql' || $database !== 'estate_luxe_test' || ($databaseUrl !== false && $databaseUrl !== '')) {
            throw new \RuntimeException('Refusing to run tests unless they use the isolated MySQL estate_luxe_test database.');
        }

        parent::setUp();

        $this->withoutVite();
    }

    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app->make('config');
        $connection = $config->get('database.default');
        $databaseConfig = $config->get("database.connections.{$connection}", []);

        if (
            $connection !== 'mysql'
            || ($databaseConfig['database'] ?? null) !== 'estate_luxe_test'
            || ! empty($databaseConfig['url'])
            || ($databaseConfig['host'] ?? null) !== '127.0.0.1'
            || (string) ($databaseConfig['port'] ?? '') !== '3307'
            || ! empty($databaseConfig['unix_socket'])
        ) {
            throw new \RuntimeException('Refusing to run tests unless Laravel resolves to the isolated MySQL estate_luxe_test database.');
        }

        self::acquireTestDatabaseLock($databaseConfig);

        return $app;
    }

    private static function acquireTestDatabaseLock(array $databaseConfig): void
    {
        if (self::$testDatabaseLockConnection !== null) {
            return;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $databaseConfig['host'],
            $databaseConfig['port'],
            $databaseConfig['database'],
            $databaseConfig['charset'] ?? 'utf8mb4'
        );
        $connection = new \PDO(
            $dsn,
            $databaseConfig['username'] ?? null,
            $databaseConfig['password'] ?? null,
            $databaseConfig['options'] ?? []
        );
        $lock = $connection->prepare('SELECT GET_LOCK(?, 3600)');
        $lock->execute(['estate_luxe_test_phpunit']);

        if ((int) $lock->fetchColumn() !== 1) {
            throw new \RuntimeException('Could not acquire the MySQL test database lock within one hour.');
        }

        // Keep this connection open for the entire PHPUnit process to serialize migration runs.
        self::$testDatabaseLockConnection = $connection;
    }

    protected function roleRoute(string $name, string $roleSlug, array $parameters = []): string
    {
        return route($name, ['roleSlug' => $roleSlug] + $parameters);
    }
}
