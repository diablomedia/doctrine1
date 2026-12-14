<?php

declare(strict_types=1);

final class Doctrine_TestDatabase
{
    public static function resultColumn(array|Doctrine_Collection $rows, string $column): array
    {
        \PHPUnit\Framework\Assert::assertIsArray($rows);

        return array_column($rows, $column);
    }

    public static function driver(): string
    {
        return getenv('DOCTRINE_TEST_DRIVER') ?: 'sqlite';
    }

    public static function connect(?string $driver = null): PDO
    {
        $driver ??= self::driver();
        return match ($driver) {
            'sqlite' => self::sqlite(),
            'mysql'  => new PDO(...self::pdoParameters($driver)),
            default  => throw new InvalidArgumentException("Unsupported test driver: $driver"),
        };
    }

    private static function sqlite(): PDO
    {
        $pdo = class_exists(Pdo\Sqlite::class) ? Pdo\Sqlite::class : PDO::class;
        $dbh = new $pdo('sqlite::memory:');
        if (method_exists($dbh, 'createFunction')) {
            $dbh->createFunction('trim', 'trim', 1);
        } else {
            $dbh->sqliteCreateFunction('trim', 'trim', 1);
        }

        return $dbh;
    }

    public static function pdoParameters(string $driver): array
    {
        if ($driver === 'sqlite') {
            return array('sqlite::memory:');
        }

        [$port, $password] = self::mysqlCredentials($driver);
        return array("mysql:host=127.0.0.1;port=$port;dbname=doctrine_test;charset=utf8mb4", 'doctrine', $password);
    }

    public static function dsn(string $driver): string
    {
        if ($driver === 'sqlite') {
            return 'sqlite::memory:';
        }

        [$port, $password] = self::mysqlCredentials($driver);
        return "mysql://doctrine:$password@127.0.0.1:$port/doctrine_test?charset=utf8mb4";
    }

    private static function mysqlCredentials(string $driver): array
    {
        if ($driver !== 'mysql') {
            throw new InvalidArgumentException("Unsupported test driver: $driver");
        }

        $port     = getenv('DOCTRINE_MYSQL_PORT');
        $password = getenv('DOCTRINE_MYSQL_PASSWORD');
        if (!$port || !ctype_digit($port) || !$password) {
            throw new RuntimeException('Run composer test-mysql to start the disposable MySQL server.');
        }

        return array($port, $password);
    }

    // Independent sessions must be able to store different rows under the same table name.
    public static function createSessionTable(Doctrine_Connection $conn, string $model): void
    {
        foreach ($conn->export->exportSortedClassesSql(array($model), false) as $sql) {
            $conn->exec(preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $sql));
        }
    }

    public static function prepareGzipColumn(Doctrine_Table $table, string $column): void
    {
        // #413: the MySQL exporter declares gzip as text. Exercise the codec with binary storage.
        $conn = $table->getConnection();
        if ($conn instanceof Doctrine_Connection_Mysql) {
            $name  = $conn->formatter->quoteIdentifier($table->getTableName(), false);
            $field = $conn->formatter->quoteIdentifier($column, false);
            $conn->exec("ALTER TABLE $name MODIFY $field LONGBLOB");
        }
    }

    public static function prepareTables(Doctrine_Connection $conn, array $models): void
    {
        if ($conn instanceof Doctrine_Connection_Mysql) {
            self::resetMysqlSchema($conn);
            // MySQL DDL implicitly commits the transaction opened by exportClasses().
            foreach ($conn->export->exportSortedClassesSql($models, false) as $sql) {
                $conn->exec($sql);
            }
        } else {
            foreach ($models as $name) {
                $table = $conn->getTable(ucwords($name));
                $conn->exec('DROP TABLE IF EXISTS ' . $table->getTableName());
            }
            $conn->export->exportClasses($models);
        }
    }

    private static function resetMysqlSchema(Doctrine_Connection_Mysql $conn): void
    {
        // The previous fixture can have foreign keys into this fixture's tables.
        $tables = $conn->fetchColumn('SHOW TABLES');
        if (!$tables) {
            return;
        }

        $conn->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($tables as $table) {
                // SHOW TABLES returns literal names, including reserved words and dots.
                $conn->exec('DROP TABLE ' . $conn->formatter->quoteIdentifier($table, false));
            }
        } finally {
            $conn->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
