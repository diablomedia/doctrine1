<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('database')]
#[Group('export')]
final class MysqlConstraintTest extends TestCase
{
    private Doctrine_Connection_Mysql $conn;

    protected function setUp(): void
    {
        $conn = Doctrine_Manager::connection(Doctrine_TestDatabase::connect('mysql'));
        self::assertInstanceOf(Doctrine_Connection_Mysql::class, $conn);
        $this->conn = $conn;
        // InnoDB foreign keys require regular tables in the disposable test database.
        Doctrine_TestDatabase::prepareTables($this->conn, array());
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::resetInstance();
    }

    public function testFixtureResetDropsReservedTableNamesWithQuotingDisabled(): void
    {
        $this->conn->exec('CREATE TABLE `order` (id INT)');
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
        Doctrine_TestDatabase::prepareTables($this->conn, array());
        self::assertNotContains('order', $this->conn->fetchColumn('SHOW TABLES'));
    }

    private function createRelatedTables(string $onDelete, string $onUpdate): void
    {
        $this->conn->export->createTable('owner_record', array(
            'id' => array('type' => 'integer', 'primary' => true),
        ), array('type' => 'InnoDB'));
        $this->conn->export->createTable('owned_item', array(
            'id'       => array('type' => 'integer', 'primary' => true),
            'owner_id' => array('type' => 'integer'),
        ), array(
            'type'        => 'InnoDB',
            'foreignKeys' => array(array(
                'name'         => 'item_owner',
                'local'        => 'owner_id',
                'foreignTable' => 'owner_record',
                'foreign'      => 'id',
                'onDelete'     => $onDelete,
                'onUpdate'     => $onUpdate,
            )),
        ));
        $this->conn->exec('INSERT INTO owner_record (id) VALUES (1), (2)');
        $this->conn->exec('INSERT INTO owned_item (id, owner_id) VALUES (10, 1), (11, 1), (12, 2)');
    }

    public function testCascadeFollowsOnlyTheChangedParent(): void
    {
        $this->createRelatedTables('CASCADE', 'CASCADE');
        $this->conn->exec('UPDATE owner_record SET id = 3 WHERE id = 1');
        self::assertSame(array(3, 3, 2), $this->conn->fetchColumn('SELECT owner_id FROM owned_item ORDER BY id'));
        $this->conn->exec('DELETE FROM owner_record WHERE id = 3');
        self::assertSame(array(12), $this->conn->fetchColumn('SELECT id FROM owned_item'));
    }

    public function testRestrictBlocksKeyChangeAndSetNullKeepsChildren(): void
    {
        $this->createRelatedTables('SET NULL', 'RESTRICT');
        try {
            $this->conn->exec('UPDATE owner_record SET id = 3 WHERE id = 1');
            self::fail('A referenced key should not change under RESTRICT.');
        } catch (Doctrine_Connection_Mysql_Exception $e) {
            self::assertSame(23000, $e->getCode(), $e->getMessage());
        }
        $this->conn->exec('DELETE FROM owner_record WHERE id = 1');
        self::assertSame(array(null, null, 2), $this->conn->fetchColumn('SELECT owner_id FROM owned_item ORDER BY id'));
    }

    public function testDroppingForeignKeyRemovesMetadataAndAllowsOrphan(): void
    {
        $this->createRelatedTables('RESTRICT', 'RESTRICT');
        self::assertSame(
            array(array('table' => 'owner_record', 'local' => 'owner_id', 'foreign' => 'id')),
            $this->conn->import->listTableRelations('owned_item')
        );
        $sql = 'INSERT INTO owned_item (id, owner_id) VALUES (13, 99)';
        try {
            $this->conn->exec($sql);
            self::fail('A foreign key should reject an unknown owner.');
        } catch (Doctrine_Connection_Mysql_Exception $e) {
            self::assertSame(23000, $e->getCode(), $e->getMessage());
        }
        $this->conn->export->dropForeignKey('owned_item', 'item_owner');
        self::assertSame(array(), $this->conn->import->listTableRelations('owned_item'));
        $this->conn->exec($sql);
        self::assertSame(99, $this->conn->fetchOne('SELECT owner_id FROM owned_item WHERE id = 13'));
    }

    public function testCompositeForeignKeyRequiresAMatchingPair(): void
    {
        $this->conn->export->createTable('tenant_item', array(
            'tenant_id' => array('type' => 'integer', 'primary' => true),
            'item_id'   => array('type' => 'integer', 'primary' => true),
        ));
        $this->conn->export->createTable('item_note', array(
            'tenant_id' => array('type' => 'integer'),
            'item_id'   => array('type' => 'integer'),
        ), array('foreignKeys' => array(array(
            'local'        => array('tenant_id', 'item_id'),
            'foreignTable' => 'tenant_item',
            'foreign'      => array('tenant_id', 'item_id'),
        ))));
        $this->conn->exec('INSERT INTO tenant_item VALUES (1, 10), (2, 20)');
        $this->conn->exec('INSERT INTO item_note VALUES (1, 10)');
        $this->expectException(Doctrine_Connection_Mysql_Exception::class);
        $this->expectExceptionCode(23000);
        $this->conn->exec('INSERT INTO item_note VALUES (1, 20)');
    }

    public function testUniquePrefixIndexRejectsValuesWithTheSamePrefix(): void
    {
        $this->conn->export->createTable('item_code', array(
            'code' => array('type' => 'string', 'length' => 32),
        ), array('indexes' => array(
            'code_prefix' => array('type' => 'unique', 'fields' => array('code' => array('length' => 3))),
        )));
        $this->conn->exec("INSERT INTO item_code VALUES ('ABC-one'), ('ABD-two')");
        $this->expectException(Doctrine_Connection_Mysql_Exception::class);
        $this->expectExceptionCode(23000);
        $this->conn->exec("INSERT INTO item_code VALUES ('ABC-three')");
    }

    public function testUniqueIntegerColumnRejectsDuplicates(): void
    {
        $this->conn->export->createTable('serial_numbers', array(
            'number' => array('type' => 'integer', 'unique' => true),
        ));
        $this->conn->exec('INSERT INTO serial_numbers VALUES (42)');
        $this->expectException(Doctrine_Connection_Mysql_Exception::class);
        $this->expectExceptionCode(23000);
        $this->conn->exec('INSERT INTO serial_numbers VALUES (42)');
    }

    public function testAddingAndRemovingColumnsPreservesExistingRows(): void
    {
        $this->conn->export->createTable('item_code', array('code' => array('type' => 'integer')));
        $this->conn->exec('INSERT INTO item_code (code) VALUES (42)');
        $this->conn->export->alterTable('item_code', array('add' => array(
            'priority' => array('type' => 'integer', 'default' => 10),
            'label'    => array('type' => 'string', 'length' => 32, 'default' => 'new'),
        )));
        self::assertSame(array(42, 10, 'new'), $this->conn->fetchArray('SELECT code, priority, label FROM item_code'));
        $this->conn->export->alterTable('item_code', array('remove' => array('priority' => array(), 'label' => array())));
        self::assertSame(array('code'), array_keys($this->conn->import->listTableColumns('item_code')));
        self::assertSame(42, $this->conn->fetchOne('SELECT code FROM item_code'));
    }

    public function testChangeAndRenamePreserveIndexedValues(): void
    {
        $this->conn->export->createTable('item_code', array(
            'code' => array('type' => 'string', 'length' => 8),
        ), array('indexes' => array('by_code' => array('type' => 'unique', 'fields' => array('code')))));
        $this->conn->exec("INSERT INTO item_code VALUES ('original')");
        $this->conn->export->alterTable('item_code', array(
            'rename' => array('code' => array('name' => 'label')),
            'change' => array('label' => array('definition' => array('type' => 'string', 'length' => 32))),
        ));
        $this->conn->exec("INSERT INTO item_code (label) VALUES ('longer than eight')");
        self::assertSame(array('longer than eight', 'original'), $this->conn->fetchColumn('SELECT label FROM item_code ORDER BY label'));
        $this->expectException(Doctrine_Connection_Mysql_Exception::class);
        $this->expectExceptionCode(23000);
        $this->conn->exec("INSERT INTO item_code (label) VALUES ('original')");
    }
}
