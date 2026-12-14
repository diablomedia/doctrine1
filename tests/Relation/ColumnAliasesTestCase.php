<?php
#[\PHPUnit\Framework\Attributes\Group('relation')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Relation_ColumnAliasesTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array(
            'ColumnAliasTest2',
            'ColumnAliasTest3',
        );

        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testCompoundSave(): void
    {
        $c2                           = new ColumnAliasTest2();
        $c2->alias1                   = 'foo';
        $c2->ColumnAliasTest3->alias1 = 'bar';
        $c2->save();

        $this->assertNotNull($c2->column_alias_test3_id);
        $this->conn->clear();
        $reloaded = $this->conn->getTable('ColumnAliasTest2')->find($c2->id);
        self::assertInstanceOf(ColumnAliasTest2::class, $reloaded);
        $this->assertSame('bar', $reloaded->ColumnAliasTest3->alias1);
    }


    public function testHasOneCompoundSave2(): void
    {
        $c3                           = new ColumnAliasTest3();
        $c3->alias1                   = 'foo';
        $c3->ColumnAliasTest2->alias1 = 'bar';
        $c3->save();

        $this->assertNotNull($c3->id);
        $this->conn->clear();
        $reloaded = $this->conn->getTable('ColumnAliasTest3')->find($c3->id);
        self::assertInstanceOf(ColumnAliasTest3::class, $reloaded);
        $this->assertSame('bar', $reloaded->ColumnAliasTest2->alias1);
    }
}

/**
 * @property int|string|null $id
 * @property ColumnAliasTest3 $ColumnAliasTest3
 * @property string|null $alias1
 * @property int|string|null $column_alias_test3_id
 */
class ColumnAliasTest2 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('column_alias_test2_id as id', 'integer', null, array('autoincrement' => true, 'primary' => true));
        $this->hasColumn('column1 as alias1', 'string', 200);
        $this->hasColumn('column2 as alias2', 'integer', 4);
        $this->hasColumn('relation_id as column_alias_test3_id', 'integer', null, array('notnull' => true));
    }

    public function setUp()
    {
        $this->hasOne('ColumnAliasTest3', array('local' => 'column_alias_test3_id', 'foreign' => 'id'));
    }
}

/**
 * @property int|string|null $id
 * @property ColumnAliasTest2 $ColumnAliasTest2
 * @property string|null $alias1
 */
class ColumnAliasTest3 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('column_alias_test3_id as id', 'integer', null, array('autoincrement' => true, 'primary' => true));
        $this->hasColumn('column1 as alias1', 'string', 200);
        $this->hasColumn('column2 as alias2', 'integer', 4);
    }

    public function setUp()
    {
        $this->hasOne('ColumnAliasTest2', array('local' => 'id', 'foreign' => 'column_alias_test3_id'));
    }
}
