<?php

declare(strict_types=1);

use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

abstract class RecordPropertyTestBase extends TestCase
{
    use TestTrait;

    protected Doctrine_Table $table;

    protected function setUp(): void
    {
        $connection = Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
        Doctrine_TestDatabase::prepareTables($connection, []);
        $this->table = $connection->getTable(SerializeTest::class);
        $this->table->setColumn('payload', 'json');
        $this->table->setColumn('amount', 'decimal', 10, ['scale' => 3]);
        $this->table->export();
        Doctrine_TestDatabase::prepareGzipColumn($this->table, 'gziptest');
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::getInstance()->closeConnection($this->table->getConnection());
    }

    /** @param callable(SerializeTest): void $check */
    protected function withNewRecord(callable $check): void
    {
        // Eris retries smaller examples within the same PHPUnit test.
        $connection = $this->table->getConnection();
        $connection->beginTransaction();
        try {
            $record = $this->table->create();
            self::assertInstanceOf(SerializeTest::class, $record);
            $check($record);
        } finally {
            $connection->rollback();
            $this->table->clear();
            $this->table->getRepository()->evictAll();
        }
    }
}
