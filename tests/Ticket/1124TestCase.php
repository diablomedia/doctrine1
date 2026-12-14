<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1124TestCase extends Doctrine_UnitTestCase
{
    public const NO_ALIAS         = 5;
    public const SOMETHING_ELSE   = 8;
    public const TABLEIZED_ALIAS  = 27;
    public const CLASSIFIED_ALIAS = 29;
    public const ANOTHER_ALIAS    = 30;

    public function prepareTables(): void
    {
        $this->tables   = array();
        $this->tables[] = 'Ticket_1124_Record';

        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $record                  = new Ticket_1124_Record();
        $record->no_alias        = self::NO_ALIAS;
        $record->somethingElse   = self::SOMETHING_ELSE;
        $record->tableizedAlias  = self::TABLEIZED_ALIAS;
        $record->ClassifiedAlias = self::CLASSIFIED_ALIAS;
        $record->another_Alias   = self::ANOTHER_ALIAS;
        $record->save();
    }

    private function assertIsSampleRecord(Ticket_1124_Record $record): void
    {
        $this->assertNotNull($record);
        $this->assertEquals(self::NO_ALIAS, $record->no_alias);
        $this->assertEquals(self::SOMETHING_ELSE, $record->somethingElse);
        $this->assertEquals(self::TABLEIZED_ALIAS, $record->tableizedAlias);
        $this->assertEquals(self::CLASSIFIED_ALIAS, $record->ClassifiedAlias);
    }

    public function testFindByUnaliasedColumnWorks(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneByNoAlias(self::NO_ALIAS);
        $this->assertIsSampleRecord($r);
    }

    public function testFindByDisjointlyAliasedColumnWorks(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneBysomethingElse(self::SOMETHING_ELSE);	// test currently fails

        $this->assertIsSampleRecord($r);
    }

    public function testFindByDisjointlyAliasedColumnWorks2(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneBydisjoint_alias(self::SOMETHING_ELSE);	// test currently fails

        $this->assertIsSampleRecord($r);
    }

    public function testFindByDisjointlyAliasedColumnWorks3(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneByDisjointAlias(self::SOMETHING_ELSE);	// test currently fails

        $this->assertIsSampleRecord($r);
    }

    public function testFindByTableizedAliasedColumnWorks(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneBytableizedAlias(self::TABLEIZED_ALIAS);	// test currently fails

        $this->assertIsSampleRecord($r);
    }

    public function testFindByTableizedAliasedColumnWorks2(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneBytableized_alias(self::TABLEIZED_ALIAS);	// test currently fails

        $this->assertIsSampleRecord($r);
    }

    public function testFindByClassifiedAliasedColumnWorks(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneByClassifiedAlias(self::CLASSIFIED_ALIAS);	// test currently fails

        $this->assertIsSampleRecord($r);
    }

    public function testFindByAnotherAliasedColumnWorks(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneByTest(self::ANOTHER_ALIAS);	// test currently fails

        $this->assertIsSampleRecord($r);
    }

    public function testFindByAnotherAliasedColumnWorks2(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneBytest(self::ANOTHER_ALIAS);	// test currently fails

        $this->assertIsSampleRecord($r);
    }

    public function testFindByAnotherAliasedColumnWorks3(): void
    {
        $r = Doctrine_Core::getTable('Ticket_1124_Record')->findOneByanother_Alias(self::ANOTHER_ALIAS);	// test currently fails

        $this->assertIsSampleRecord($r);
    }
}

/**
 * @property int|string|null $ClassifiedAlias
 * @property int|string|null $another_Alias
 * @property int|string|null $no_alias
 * @property int|string|null $somethingElse
 * @property int|string|null $tableizedAlias
 */
class Ticket_1124_Record extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('emb1_record');
        $this->hasColumn('id', 'integer', 15, array('autoincrement' => true, 'unsigned' => true, 'primary' => true, 'notnull' => true));
        $this->hasColumn('no_alias', 'integer', 4);	// column with no aliasing
        $this->hasColumn('disjoint_alias as somethingElse', 'integer', 4);	// column whose alias has no relation to the column itself
        $this->hasColumn('tableized_alias as tableizedAlias', 'integer', 4);	// column whose alias' tableized form is equivalent to the column name itself
        $this->hasColumn('w00t as ClassifiedAlias', 'integer', 4);
        $this->hasColumn('test as another_Alias', 'integer', 4);
    }
}
