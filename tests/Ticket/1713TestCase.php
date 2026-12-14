<?php
/**
 * Doctrine_Ticket_1713TestCase
 */

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1713TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Parent1713');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $record          = new Child1713A();
        $record['title'] = 'Child1713A';
        $record->save();
    }

    public function testInheritanceSubclasses(): void
    {
        $records = Doctrine_Query::create()->query('FROM Parent1713 m');

        foreach ($records as $rec) {
            $this->assertEquals(get_class($rec), $rec['title']);
        }
    }
}

class Parent1713 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('mytable');
        $this->hasColumn('id', 'integer', 4, array(
      'primary'       => true,
      'autoincrement' => true,
      'notnull'       => true,
    ));

        $this->hasColumn('title', 'string', 255, array());
        $this->hasColumn('PHP_TYPE as phpType', 'integer', 11, array());

        $this->setSubclasses(
            array('Child1713A' => array('phpType' => 1))
        );
    }

    public function setUp()
    {
    }
}

class Child1713A extends Parent1713
{
}
