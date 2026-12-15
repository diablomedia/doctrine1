<?php

declare(strict_types=1);

use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

abstract class QueryPropertyTestBase extends TestCase
{
    use TestTrait;

    protected const STORED_IDS = [1, 3, 4, 6, 9];

    protected Doctrine_Connection $connection;
    protected Doctrine_Table $table;

    protected function setUp(): void
    {
        $this->connection = Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
        Doctrine_TestDatabase::prepareTables($this->connection, []);
        $this->table = $this->connection->getTable(PropertyQueryItem::class);
        $this->table->export();
        foreach (self::STORED_IDS as $id) {
            $this->connection->insert($this->table, ['id' => $id]);
        }
    }

    protected function tearDown(): void
    {
        // Clear component bindings as well as any secondary sessions opened by cache tests.
        Doctrine_Manager::resetInstance();
    }
}

final class PropertyQueryItem extends Doctrine_Record
{
    public function setTableDefinition(): void
    {
        $this->setTableName('property_query_items');
        $this->hasColumn('id', 'integer', null, ['primary' => true]);
    }

    public function setUp(): void
    {
        $this->hasMany('PropertyQueryChild as Children', ['local' => 'id', 'foreign' => 'item_id']);
    }
}

final class PropertyQueryChild extends Doctrine_Record
{
    public function setTableDefinition(): void
    {
        $this->hasColumn('id', 'integer', null, ['primary' => true]);
        $this->hasColumn('item_id', 'integer');
    }
}
