<?php

#[\PHPUnit\Framework\Attributes\Group('export')]
#[\PHPUnit\Framework\Attributes\Group('database')]
final class Doctrine_Export_SchemaRoundTripTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = [];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->conn->export->createTable('schema_item', [
            'id'   => ['type' => 'integer', 'primary' => true, 'autoincrement' => true],
            'code' => ['type' => 'string', 'length' => 32, 'notnull' => true],
        ]);
        $this->conn->execute('INSERT INTO schema_item (code) VALUES (?)', ['first']);
    }

    public function testDroppedTableCanBeRecreatedWithDifferentColumns(): void
    {
        $this->assertTrue($this->conn->import->tableExists('schema_item'));
        $this->conn->export->dropTable('schema_item');
        $this->assertFalse($this->conn->import->tableExists('schema_item'));

        $this->conn->export->createTable('schema_item', ['quantity' => ['type' => 'integer']]);
        $this->assertSame(['quantity'], array_keys($this->conn->import->listTableColumns('schema_item')));
        $this->assertSame([], $this->conn->fetchColumn('SELECT quantity FROM schema_item'));
    }

    public function testAddedColumnAppliesDefaultToExistingAndNewRows(): void
    {
        $changes = ['add' => [
            'status' => ['type' => 'string', 'length' => 16, 'notnull' => true, 'default' => 'pending'],
        ]];
        $this->conn->export->alterTable('schema_item', $changes, true);
        $this->assertArrayNotHasKey('status', $this->conn->import->listTableColumns('schema_item'));

        $this->conn->export->alterTable('schema_item', $changes);
        $this->conn->execute('INSERT INTO schema_item (code) VALUES (?)', ['second']);
        $this->conn->execute('INSERT INTO schema_item (code, status) VALUES (?, ?)', ['third', 'done']);
        $this->assertSame(
            ['pending', 'pending', 'done'],
            $this->conn->fetchColumn('SELECT status FROM schema_item ORDER BY id'),
        );
    }

    public function testRenamingTablePreservesRowsAndGeneratedKeys(): void
    {
        $this->conn->export->alterTable('schema_item', ['name' => 'schema_archive']);
        $this->assertFalse($this->conn->import->tableExists('schema_item'));
        $this->assertTrue($this->conn->import->tableExists('schema_archive'));
        $this->conn->execute('INSERT INTO schema_archive (code) VALUES (?)', ['second']);
        $this->assertSame(['first', 'second'], $this->conn->fetchColumn('SELECT code FROM schema_archive ORDER BY id'));
    }

    public function testNonUniqueIndexAllowsDuplicateRowsAndCanBeDropped(): void
    {
        $this->conn->export->createIndex('schema_item', 'by_code', ['fields' => ['code']]);
        $this->assertCount(1, $this->conn->import->listTableIndexes('schema_item'));
        $this->conn->execute('INSERT INTO schema_item (code) VALUES (?)', ['first']);
        $this->conn->export->dropIndex('schema_item', 'by_code');
        $this->assertSame([], $this->conn->import->listTableIndexes('schema_item'));
        $this->assertSame(['first', 'first'], $this->conn->fetchColumn('SELECT code FROM schema_item'));
    }

    public function testUniqueIndexRejectsDuplicatesUntilDropped(): void
    {
        $this->conn->export->createIndex('schema_item', 'by_code', ['type' => 'unique', 'fields' => ['code']]);
        $this->assertTrue($this->conn->import->tableConstraintExists('by_code', 'schema_item'));
        $sql = 'INSERT INTO schema_item (code) VALUES (?)';
        try {
            $this->conn->execute($sql, ['first']);
            $this->fail('The unique index allowed a duplicate code.');
        } catch (Doctrine_Connection_Exception $e) {
            $this->assertSame(23000, $e->getCode(), $e->getMessage());
        }

        $this->conn->export->dropIndex('schema_item', 'by_code');
        $this->assertFalse($this->conn->import->tableConstraintExists('by_code', 'schema_item'));
        $this->conn->execute($sql, ['first']);
        $this->assertSame(['first', 'first'], $this->conn->fetchColumn('SELECT code FROM schema_item'));
    }

    public function testCompositePrimaryKeyAllowsRepeatingEitherColumnButNotThePair(): void
    {
        $this->conn->export->createTable('item_link', [
            'item_id' => ['type' => 'integer', 'primary' => true, 'notnull' => true],
            'tag_id'  => ['type' => 'integer', 'primary' => true, 'notnull' => true],
        ]);
        $insert = 'INSERT INTO item_link (item_id, tag_id) VALUES (?, ?)';
        foreach ([[1, 1], [1, 2], [2, 1]] as $pair) {
            $this->conn->execute($insert, $pair);
        }
        try {
            $this->conn->execute($insert, [1, 2]);
            $this->fail('A duplicate pair should violate the primary key.');
        } catch (Doctrine_Connection_Exception $e) {
            $this->assertSame(23000, $e->getCode(), $e->getMessage());
        }
        $this->assertSame(3, $this->conn->fetchOne('SELECT COUNT(*) FROM item_link'));
    }

    public function testSortedUniqueIndexAllowsMultipleNulls(): void
    {
        $this->conn->export->createTable('item_alias', [
            'item_id'    => ['type' => 'integer', 'notnull' => true],
            'alias_name' => ['type' => 'string', 'length' => 40],
        ], ['indexes' => [
            'unique_alias' => [
                'type'   => 'unique',
                'fields' => ['item_id' => ['sorting' => 'asc'], 'alias_name' => ['sorting' => 'desc']],
            ],
        ]]);
        $insert = 'INSERT INTO item_alias (item_id, alias_name) VALUES (?, ?)';
        foreach ([[1, null], [1, null], [1, 'blue'], [2, 'blue']] as $alias) {
            $this->conn->execute($insert, $alias);
        }
        $this->assertSame(2, $this->conn->fetchOne('SELECT COUNT(*) FROM item_alias WHERE alias_name IS NULL'));
        $this->expectException(Doctrine_Connection_Exception::class);
        $this->expectExceptionCode(23000);
        $this->conn->execute($insert, [1, 'blue']);
    }

    public function testUniqueIndexCreationFailsOnExistingDuplicatesWithoutLosingData(): void
    {
        $this->conn->exec("INSERT INTO schema_item (code) VALUES ('first')");
        try {
            $this->conn->export->createIndex('schema_item', 'by_code', ['type' => 'unique', 'fields' => ['code']]);
            $this->fail('Creating a unique index over duplicates should fail.');
        } catch (Doctrine_Connection_Exception $e) {
            $this->assertSame(23000, $e->getCode(), $e->getMessage());
        }
        $this->assertFalse($this->conn->import->tableConstraintExists('by_code', 'schema_item'));
        $this->assertSame(['first', 'first'], $this->conn->fetchColumn('SELECT code FROM schema_item'));
    }

    public function testIndexCreatedWithTheTableQuotesReservedIdentifiers(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);
        $this->conn->export->createTable('order', [
            'group' => ['type' => 'integer'],
        ], ['indexes' => ['by_group' => ['type' => 'unique', 'fields' => ['group']]]]);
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
        $this->conn->export->createIndex('schema_item', 'by_code', ['fields' => ['code' => ['sorting' => 'sideways']]]);
    }

    public function testUnknownIndexTypeIsRejected(): void
    {
        $this->expectException(Doctrine_Export_Exception::class);
        $this->expectExceptionMessage('Unknown type unsupported');
        $this->conn->export->createIndex('schema_item', 'by_code', ['type' => 'unsupported', 'fields' => ['code']]);
    }
}
