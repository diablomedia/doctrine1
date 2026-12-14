<?php

declare(strict_types=1);

#[\PHPUnit\Framework\Attributes\Group('database')]
final class Doctrine_Table_FieldMappingTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Account', 'Email', 'Entity', 'Book', 'ColumnAliasTest');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testNamedLookupHonorsParametersAndHydrationMode(): void
    {
        $table = $this->conn->getTable('Account');
        $table->create(array('amount' => 10))->save();
        $account = $table->create(array('amount' => 20));
        self::assertInstanceOf(Account::class, $account);
        $account->save();
        $table->addNamedQuery('above', 'SELECT a.id, a.amount FROM Account a WHERE a.amount > ?');
        self::assertSame(
            array(array('id' => (int) $account->id, 'amount' => 20)),
            $table->find('above', array(10), Doctrine_Core::HYDRATE_ARRAY)
        );
        self::assertFalse($table->find(null));
        self::assertFalse($table->find(array((int) $account->id + 1)));
    }

    public function testPrimaryKeyOptionsRespectAliasesAndRepeatedChanges(): void
    {
        $table = $this->conn->getTable('ColumnAliasTest');
        $table->setColumnOption('bookId', 'primary', true);
        $table->setColumnOption('bookId', 'primary', true);
        self::assertSame(array('id', 'bookId'), $table->getIdentifier());
        self::assertSame(array('id', 'book_id'), $table->getIdentifierColumnNames());
        self::assertTrue($table->getDefinitionOf('bookId')['primary']);

        $table->setColumnOption('bookId', 'primary', false);
        $table->setColumnOption('bookId', 'primary', false);
        self::assertSame(array('id'), $table->getIdentifierColumnNames());
        self::assertFalse($table->getDefinitionOf('bookId')['primary']);
    }

    public function testFinderResolvesLongestFieldAndGroupsAlternatives(): void
    {
        $table = $this->conn->getTable('ColumnAliasTest');
        $table->setColumn('book AS title', 'string', 40, 'notnull|unique');
        $table->setColumn('book_id_code AS bookIdCode', 'string', 16);
        self::assertSame('book', $table->getColumnName('title'));
        self::assertTrue($table->getDefinitionOf('title')['notnull']);
        self::assertTrue($table->getDefinitionOf('title')['unique']);
        self::assertSame(
            '(dctrn_find.bookIdCode = ? OR dctrn_find.bookId = ?) AND dctrn_find.title = ?',
            $table->buildFindByWhere('BookIdCodeOrBookIdAndTitle')
        );

        $this->expectException(Doctrine_Table_Exception::class);
        $this->expectExceptionMessage('Invalid expression found');
        $table->buildFindByWhere('BookIdAndUnknown');
    }

    public function testHydrationKeepsLargeIntegersAndDecodesStructuredFields(): void
    {
        $table = $this->conn->getTable('ColumnAliasTest');
        self::assertSame('18446744073709551615', $table->prepareValue('alias2', '18446744073709551615'));
        self::assertSame(array('a', 'b'), $table->prepareValue('alias1', 'a,b', 'set'));
        self::assertFalse($table->prepareValue('alias1', '0', 'boolean'));
        self::assertNull($table->prepareValue('alias1', null, 'boolean'));
        self::assertSame(array('count' => 0), $table->prepareValue('alias1', serialize(array('count' => 0)), 'array'));
        self::assertNull($table->prepareValue('alias1', 'null', 'json'));
        self::assertSame(array(0, false), $table->prepareValue('alias1', '[0,false]', 'json'));

        $this->expectException(Doctrine_Table_Exception::class);
        $this->expectExceptionMessage('Json decoding of alias1 failed');
        $table->prepareValue('alias1', '{', 'json');
    }
}
