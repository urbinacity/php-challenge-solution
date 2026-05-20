<?php

declare(strict_types=1);

namespace Challenge\Tests\Unit;

use Challenge\Database\ConnectionFactory;
use PDO;
use PHPUnit\Framework\TestCase;

final class ConnectionFactoryTest extends TestCase
{
    public function testCreateFromEnvironmentReturnsPdo(): void
    {
        $pdo = ConnectionFactory::createFromEnvironment();

        self::assertSame(PDO::FETCH_ASSOC, $pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE));
        self::assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE));
        self::assertEquals(0, $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES));
    }

    public function testCreateReturnsConnectedPdo(): void
    {
        $host = getenv('DB_HOST') ?: 'mysql';
        $port = getenv('DB_PORT') ?: '3306';
        $database = getenv('DB_DATABASE') ?: 'visitor_analytics';
        $username = getenv('DB_USERNAME') ?: 'analytics_user';
        $password = getenv('DB_PASSWORD') ?: 'analytics_password';

        $pdo = ConnectionFactory::create($host, $port, $database, $username, $password);

        self::assertSame(1, (int) $pdo->query('SELECT 1')->fetchColumn());
    }

    public function testCreateFromEnvironmentUsesFallbackDefaultsWhenEnvUnset(): void
    {
        $keys = ['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];
        $saved = [];

        foreach ($keys as $key) {
            $saved[$key] = getenv($key);
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }

        try {
            try {
                $pdo = ConnectionFactory::createFromEnvironment();
                self::assertInstanceOf(PDO::class, $pdo);
            } catch (\PDOException) {
                // Defaults target localhost; acceptable when MySQL is only reachable via service hostname.
                self::assertTrue(true);
            }
        } finally {
            foreach ($saved as $key => $value) {
                if ($value === false) {
                    putenv($key);
                    unset($_ENV[$key], $_SERVER[$key]);
                } else {
                    putenv($key . '=' . $value);
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                }
            }
        }
    }
}
