<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_2158TestCase extends Doctrine_UnitTestCase
{
    /** @var T2158_Model1 */
    protected $myModel;

    public function prepareTables(): void
    {
        $this->tables[] = 'T2158_Model1';
        $this->tables[] = 'T2158_Model2';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->myModel = new T2158_Model1();
        $this->myModel->save();
    }

    public function testInit(): void
    {
        $this->assertTrue($this->myModel->exists());
    }

    // This produces a failing test
    public function testTest(): void
    {
        $q = Doctrine_Core::getTable('T2158_Model2')->createQuery('m2')->leftJoin('m2.Relation m1 ON m2.id    = m1.m2_id');
        $this->assertEquals('SELECT t.id AS t__id, t2.id AS t2__id, t2.title AS t2__title, t2.m2_id AS t2__m2_id FROM t2158__model2 t LEFT JOIN t2158__model1 t2 ON (t.id = t2.m2_id)', $q->getSqlQuery());
        //$rs = $q->execute();
    }
}

class T2158_Model1 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('title', 'string');
        $this->hasColumn('m2_id', 'integer');
    }
}

class T2158_Model2 extends Doctrine_Record
{
    public function setTableDefinition()
    {
    }


    public function setUp()
    {
        $this->hasMany(
            'T2158_Model1 as Relation',
            array(
                'local'   => 'id',
                'foreign' => 'm2_id',
            )
        );
    }
}
