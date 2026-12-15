<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

final class ConnectionStringPropertyTest extends TestCase
{
    use TestTrait;

    public function testMysqlCredentialsAndOptionsStaySeparateFromThePdoDsn(): void
    {
        $this->forAll(
            Generators::elements('localhost', '127.0.0.1', 'db.example.test'),
            Generators::elements(null, 3306, 3307, 65535),
            Generators::elements('utf8mb4', 'latin1'),
            DoctrineGenerators::paddedInteger(),
        )
            ->then(function (string $host, ?int $port, string $charset, string $suffix): void {
                $db = "shop_$suffix";
                $url = "mysql://user$suffix:pass$suffix@$host" . ($port === null ? '' : ":$port") . "/$db?";
                $dsn = "mysql:host=$host" . ($port === null ? '' : ";port=$port") . ";dbname=$db;charset=$charset";
                foreach (["charset=$charset&other=$suffix", "other=$suffix&charset=$charset"] as $options) {
                    $parts = Doctrine_Manager::getInstance()->parseDsn($url . $options);
                    self::assertSame($dsn, $parts['dsn']);
                    self::assertSame($db, $parts['database']);
                    self::assertSame($port, $parts['port']);
                    self::assertSame("user$suffix", $parts['user']);
                    self::assertSame("pass$suffix", $parts['pass']);
                    self::assertSame("other=$suffix", $parts['query']);
                }
            });
    }

    public function testMysqlRequiresADatabaseEvenWithCredentialsOrOptions(): void
    {
        $this->forAll(
            Generators::elements('localhost', 'root@db', 'user:pass@db:3307'),
            Generators::elements('', '/', '?charset=utf8mb4', '/?charset=utf8mb4'),
        )
            ->then(function (string $host, string $suffix): void {
                try {
                    Doctrine_Manager::getInstance()->parseDsn("mysql://$host$suffix");
                    self::fail('A MySQL connection without a database was accepted.');
                } catch (Doctrine_Manager_Exception $error) {
                    self::assertStringContainsString('No database', $error->getMessage());
                }
            });
    }

    public function testEquivalentSqlitePathsProduceIdenticalDatabaseNames(): void
    {
        $this->forAll(DoctrineGenerators::paddedInteger(), Generators::elements('C', 'D', 'Z'))
            ->then(function (string $suffix, string $drive): void {
                $path = "/data/shop_$suffix.db";
                $windows = $drive . ':' . $path;
                foreach ([
                    $path => ["sqlite:$path", "sqlite:///$path"],
                    $windows => ["sqlite:///$windows", 'sqlite://' . str_replace('/', '\\', $windows)],
                    ':memory:' => ['sqlite::memory:', 'sqlite://:memory:'],
                ] as $database => $urls) {
                    foreach ($urls as $url) {
                        $parts = Doctrine_Manager::getInstance()->parseDsn($url);
                        self::assertSame("sqlite:$database", $parts['dsn']);
                        self::assertSame($database, $parts['database']);
                    }
                }
            });
    }
}
