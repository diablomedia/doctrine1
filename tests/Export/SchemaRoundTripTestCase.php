<?php

#[\PHPUnit\Framework\Attributes\Group('export')]
#[\PHPUnit\Framework\Attributes\Group('database')]
final class Doctrine_Export_SchemaRoundTripTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array();
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->conn->export->createTable('schema_item', array(
            'id'   => array('type' => 'integer', 'primary' => true, 'autoincrement' => true),
            'code' => array('type' => 'string', 'length' => 32, 'notnull' => true),
        ));
        $this->conn->execute('INSERT INTO schema_item (code) VALUES (?)', array('first'));
    }

    public function testDroppedTableCanBeRecreatedWithDifferentColumns(): void
    {
        $this->assertTrue($this->conn->import->tableExists('schema_item'));
        $this->conn->export->dropTable('schema_item');
        $this->assertFalse($this->conn->import->tableExists('schema_item'));

        $this->conn->export->createTable('schema_item', array('quantity' => array('type' => 'integer')));
        $this->assertSame(array('quantity'), array_keys($this->conn->import->listTableColumns('schema_item')));
        $this->assertSame(array(), $this->conn->fetchColumn('SELECT quantity FROM schema_item'));
    }

    public function testAddedColumnAppliesDefaultToExistingAndNewRows(): void
    {
        $changes = array('add' => array(
            'status' => array('type' => 'string', 'length' => 16, 'notnull' => true, 'default' => 'pending'),
        ));
        $this->conn->export->alterTable('schema_item', $changes, true);
        $this->assertArrayNotHasKey('status', $this->conn->import->listTableColumns('schema_item'));

        $this->conn->export->alterTable('schema_item', $changes);
        $this->conn->execute('INSERT INTO schema_item (code) VALUES (?)', array('second'));
        $this->conn->execute('INSERT INTO schema_item (code, status) VALUES (?, ?)', array('third', 'done'));
        $this->assertSame(
            array('pending', 'pending', 'done'),
            $this->conn->fetchColumn('SELECT status FROM schema_item ORDER BY id')
        );
    }

    public function testRenamingTablePreservesRowsAndGeneratedKeys(): void
    {
        $this->conn->export->alterTable('schema_item', array('name' => 'schema_archive'));
        $this->assertFalse($this->conn->import->tableExists('schema_item'));
        $this->assertTrue($this->conn->import->tableExists('schema_archive'));
        $this->conn->execute('INSERT INTO schema_archive (code) VALUES (?)', array('second'));
        $this->assertSame(array('first', 'second'), $this->conn->fetchColumn('SELECT code FROM schema_archive ORDER BY id'));
    }

    public function testNonUniqueIndexAllowsDuplicateRowsAndCanBeDropped(): void
    {
        $this->conn->export->createIndex('schema_item', 'by_code', array('fields' => array('code')));
        $this->assertCount(1, $this->conn->import->listTableIndexes('schema_item'));
        $this->conn->execute('INSERT INTO schema_item (code) VALUES (?)', array('first'));
        $this->conn->export->dropIndex('schema_item', 'by_code');
        $this->assertSame(array(), $this->conn->import->listTableIndexes('schema_item'));
        $this->assertSame(array('first', 'first'), $this->conn->fetchColumn('SELECT code FROM schema_item'));
    }

    public function testUniqueIndexRejectsDuplicatesUntilDropped(): void
    {
        $this->conn->export->createIndex('schema_item', 'by_code', array('type' => 'unique', 'fields' => array('code')));
        $this->assertTrue($this->conn->import->tableConstraintExists('by_code', 'schema_item'));
        $sql = 'INSERT INTO schema_item (code) VALUES (?)';
        try {
            $this->conn->execute($sql, array('first'));
            $this->fail('The unique index allowed a duplicate code.');
        } catch (Doctrine_Connection_Exception $e) {
            $this->assertSame(23000, $e->getCode(), $e->getMessage());
        }

        $this->conn->export->dropIndex('schema_item', 'by_code');
        $this->assertFalse($this->conn->import->tableConstraintExists('by_code', 'schema_item'));
        $this->conn->execute($sql, array('first'));
        $this->assertSame(array('first', 'first'), $this->conn->fetchColumn('SELECT code FROM schema_item'));
    }

    public function testCompositePrimaryKeyAllowsRepeatingEitherColumnButNotThePair(): void
    {
        $this->conn->export->createTable('item_link', array(
            'item_id' => array('type' => 'integer', 'primary' => true, 'notnull' => true),
            'tag_id'  => array('type' => 'integer', 'primary' => true, 'notnull' => true),
        ));
        $insert = 'INSERT INTO item_link (item_id, tag_id) VALUES (?, ?)';
        foreach (array(array(1, 1), array(1, 2), array(2, 1)) as $pair) {
            $this->conn->execute($insert, $pair);
        }
        try {
            $this->conn->execute($insert, array(1, 2));
            $this->fail('A duplicate pair should violate the primary key.');
        } catch (Doctrine_Connection_Exception $e) {
            $this->assertSame(23000, $e->getCode(), $e->getMessage());
        }
        $this->assertSame(3, $this->conn->fetchOne('SELECT COUNT(*) FROM item_link'));
    }

    public function testSortedUniqueIndexAllowsMultipleNulls(): void
    {
        $this->conn->export->createTable('item_alias', array(
            'item_id'    => array('type' => 'integer', 'notnull' => true),
            'alias_name' => array('type' => 'string', 'length' => 40),
        ), array('indexes' => array(
            'unique_alias' => array(
                'type'   => 'unique',
                'fields' => array('item_id' => array('sorting' => 'asc'), 'alias_name' => array('sorting' => 'desc')),
            ),
        )));
        $insert = 'INSERT INTO item_alias (item_id, alias_name) VALUES (?, ?)';
        foreach (array(array(1, null), array(1, null), array(1, 'blue'), array(2, 'blue')) as $alias) {
            $this->conn->execute($insert, $alias);
        }
        $this->assertSame(2, $this->conn->fetchOne('SELECT COUNT(*) FROM item_alias WHERE alias_name IS NULL'));
        $this->expectException(Doctrine_Connection_Exception::class);
        $this->expectExceptionCode(23000);
        $this->conn->execute($insert, array(1, 'blue'));
    }

    public function testUniqueIndexCreationFailsOnExistingDuplicatesWithoutLosingData(): void
    {
        $this->conn->exec("INSERT INTO schema_item (code) VALUES ('first')");
        try {
            $this->conn->export->createIndex('schema_item', 'by_code', array('type' => 'unique', 'fields' => array('code')));
            $this->fail('Creating a unique index over duplicates should fail.');
        } catch (Doctrine_Connection_Exception $e) {
            $this->assertSame(23000, $e->getCode(), $e->getMessage());
        }
        $this->assertFalse($this->conn->import->tableConstraintExists('by_code', 'schema_item'));
        $this->assertSame(array('first', 'first'), $this->conn->fetchColumn('SELECT code FROM schema_item'));
    }

    public function testIndexCreatedWithTheTableQuotesReservedIdentifiers(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);
        $this->conn->export->createTable('order', array(
            'group' => array('type' => 'integer'),
        ), array('indexes' => array('by_group' => array('type' => 'unique', 'fields' => array('group')))));
        $insert = 'INSERT INTO ' . $this->conn->quoteIdentifier('order') . ' VALUES (7)';
        $this->conn->exec($insert);
        $this->expectException(Doctrine_Connection_Exception::class);
        $this->expectExceptionCode(23000);
        $this->conn->exec($insert);
    }

    public function testInvalidIndexSortDirectionIsRejected(): void
    {
        $this->expectException(Doctrine_Export_Exception::class);
        $this->expectExceptionMessage('Unknown index sorting option');
        $this->conn->export->createIndex('schema_item', 'by_code', array('fields' => array('code' => array('sorting' => 'sideways'))));
    }

    public function testUnknownIndexTypeIsRejected(): void
    {
        $this->expectException(Doctrine_Export_Exception::class);
        $this->expectExceptionMessage('Unknown type unsupported');
        $this->conn->export->createIndex('schema_item', 'by_code', array('type' => 'unsupported', 'fields' => array('code')));
    }
}
