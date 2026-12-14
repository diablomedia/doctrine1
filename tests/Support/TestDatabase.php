<?php

declare(strict_types=1);

final class Doctrine_TestDatabase
{
    public static function connect(string $driver): PDO
    {
        return match ($driver) {
            'sqlite' => self::sqlite(),
            'mysql' => self::mysql(),
            default => throw new InvalidArgumentException("Unsupported test driver: $driver"),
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

    private static function mysql(): PDO
    {
        $port = getenv('DOCTRINE_MYSQL_PORT');
        $password = getenv('DOCTRINE_MYSQL_PASSWORD');
        if (!$port || !ctype_digit($port) || !$password) {
            throw new RuntimeException('Run composer test-mysql to start the disposable MySQL server.');
        }

        return new PDO("mysql:host=127.0.0.1;port=$port;dbname=doctrine_test;charset=utf8mb4", 'doctrine', $password);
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
                $conn->exec('DROP TABLE ' . $conn->quoteIdentifier($table, true));
            }
        } finally {
            $conn->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
