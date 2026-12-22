<?php

declare(strict_types=1);

#[\PHPUnit\Framework\Attributes\Group('database')]
final class Doctrine_Table_FieldMappingTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Account', 'Email', 'Entity', 'Book', 'ColumnAliasTest'];
        parent::prepareTables();
    }

    public function prepareData(): void {}

    public function testNamedLookupHonorsParametersAndHydrationMode(): void
    {
        $table = $this->conn->getTable('Account');
        $table->create(['amount' => 10])->save();
        $account = $table->create(['amount' => 20]);
        self::assertInstanceOf(Account::class, $account);
        $account->save();
        $table->addNamedQuery('above', 'SELECT a.id, a.amount FROM Account a WHERE a.amount > ?');
        self::assertSame(
            [['id' => (int) $account->id, 'amount' => 20]],
            $table->find('above', [10], Doctrine_Core::HYDRATE_ARRAY),
        );
        self::assertFalse($table->find(null));
        self::assertFalse($table->find([(int) $account->id + 1]));
    }

    public function testPrimaryKeyOptionsRespectAliasesAndRepeatedChanges(): void
    {
        $table = $this->conn->getTable('ColumnAliasTest');
        $table->setColumnOption('bookId', 'primary', true);
        $table->setColumnOption('bookId', 'primary', true);
        self::assertSame(['id', 'bookId'], $table->getIdentifier());
        self::assertSame(['id', 'book_id'], $table->getIdentifierColumnNames());
        self::assertTrue($table->getDefinitionOf('bookId')['primary']);

        $table->setColumnOption('bookId', 'primary', false);
        $table->setColumnOption('bookId', 'primary', false);
        self::assertSame(['id'], $table->getIdentifierColumnNames());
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
            $table->buildFindByWhere('BookIdCodeOrBookIdAndTitle'),
        );

        $this->expectException(Doctrine_Table_Exception::class);
        $this->expectExceptionMessage('Invalid expression found');
        $table->buildFindByWhere('BookIdAndUnknown');
    }

    public function testFinderResolvesCamelCaseFieldAlias(): void
    {
        $table = $this->conn->getTable('ColumnAliasTest');
        self::assertSame('dctrn_find.anotherField = ?', $table->buildFindByWhere('AnotherField'));
        self::assertSame(
            'dctrn_find.anotherField = ? AND dctrn_find.bookId = ?',
            $table->buildFindByWhere('AnotherFieldAndBookId'),
        );

        $table->create(['anotherField' => 'value', 'bookId' => 7])->save();
        $found = $table->findOneByAnotherField('value');
        self::assertInstanceOf(ColumnAliasTest::class, $found);
        self::assertSame('value', $found->anotherField);
    }

    public function testMethodOwnerIsRecordedOnlyForTheNamedMethod(): void
    {
        $table = $this->conn->getTable('ColumnAliasTest');
        self::assertFalse($table->getMethodOwner('formatTitle'));
        $table->setMethodOwner('formatTitle', UserTemplate::class);
        self::assertSame(UserTemplate::class, $table->getMethodOwner('formatTitle'));
        self::assertFalse($table->getMethodOwner('formatName'));
    }

    public function testHydrationKeepsLargeIntegersAndDecodesStructuredFields(): void
    {
        $table = $this->conn->getTable('ColumnAliasTest');
        self::assertSame('18446744073709551615', $table->prepareValue('alias2', '18446744073709551615'));
        self::assertSame(['a', 'b'], $table->prepareValue('alias1', 'a,b', 'set'));
        self::assertFalse($table->prepareValue('alias1', '0', 'boolean'));
        self::assertNull($table->prepareValue('alias1', null, 'boolean'));
        self::assertSame(['count' => 0], $table->prepareValue('alias1', serialize(['count' => 0]), 'array'));
        self::assertNull($table->prepareValue('alias1', 'null', 'json'));
        self::assertSame([0, false], $table->prepareValue('alias1', '[0,false]', 'json'));

        $this->expectException(Doctrine_Table_Exception::class);
        $this->expectExceptionMessage('Json decoding of alias1 failed');
        $table->prepareValue('alias1', '{', 'json');
    }
}
