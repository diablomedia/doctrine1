<?php
/*
 * Test to ensure LocalKey Relations allow 0 for id value
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_982TestCase extends Doctrine_UnitTestCase
{
    /** @var T982_MyModel */
    protected $myModelOne;
    /** @var T982_MyModel */
    protected $myModelTwo;

    public function prepareTables(): void
    {
        $this->tables   = array();
        $this->tables[] = 'T982_MyModel';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $myModelZero           = new T982_MyModel();
        $myModelZero->id       = 0;
        $myModelZero->parentid = 0;
        $myModelZero->save();
        $this->assertSame(0, $myModelZero->id);

        $this->myModelOne           = new T982_MyModel();
        $this->myModelOne->id       = 1;
        $this->myModelOne->parentid = 0;
        $this->myModelOne->save();

        $this->myModelTwo           = new T982_MyModel();
        $this->myModelTwo->id       = 2;
        $this->myModelTwo->parentid = 1;
        $this->myModelTwo->save();
    }

    public function testTicket(): void
    {
        $this->conn->getTable('T982_MyModel')->clear();

        $myModelZero = $this->conn->getTable('T982_MyModel')->find(0);
        self::assertInstanceOf(T982_MyModel::class, $myModelZero);

        $this->assertEquals(0, $myModelZero->id);
        $this->assertEquals(0, $myModelZero->parentid);
        $this->assertTrue($myModelZero->parent->exists());
        $this->assertTrue(ctype_digit((string) $myModelZero->parent->id));
        $this->assertSame($myModelZero, $myModelZero->parent);
        $this->assertEquals('0', $myModelZero->parent->id);
        $this->assertEquals('0', $myModelZero->parent->parentid);

        $myModelOne = $this->conn->getTable('T982_MyModel')->find(1);
        self::assertInstanceOf(T982_MyModel::class, $myModelOne);

        $this->assertEquals('1', $myModelOne->id);
        $this->assertEquals('0', $myModelOne->parentid);
        $this->assertTrue($myModelOne->parent->exists());
        $this->assertTrue(ctype_digit((string) $myModelOne->parent->id));
        $this->assertEquals('0', $myModelOne->parent->id);
        $this->assertEquals('0', $myModelOne->parent->parentid);

        $myModelTwo = $this->conn->getTable('T982_MyModel')->find(2);
        self::assertInstanceOf(T982_MyModel::class, $myModelTwo);

        $this->assertEquals('2', $myModelTwo->id);
        $this->assertEquals('1', $myModelTwo->parentid);
        $this->assertEquals('1', $myModelTwo->parent->id);
        $this->assertEquals('0', $myModelTwo->parent->parentid);
    }
}

/**
 * @property int|string|null $id
 * @property int|string|null $parentid
 * @property T982_MyModel $parent
 */
class T982_MyModel extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array('primary' => true, 'notnull' => true));
        $this->hasColumn('parentid', 'integer', 4, array('notnull' => true));
    }

    public function setUp()
    {
        $this->hasOne('T982_MyModel as parent', array('local' => 'parentid', 'foreign' => 'id'));
    }
}
