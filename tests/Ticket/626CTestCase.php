<?php

/**
 * Doctrine_Ticket_626_TestCase
 *
 * @package     Doctrine
 * @author      Tamcy <7am.online@gmail.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_626CTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('T626C_Student1', 'T626C_Student2');
        parent::prepareTables();
    }

    /** @param class-string<T626C_Student1|T626C_Student2> $cls */
    protected function newStudent(string $cls, int|string $id, string $name): Doctrine_Record
    {
        $u       = new $cls;
        $u->id   = $id;
        $u->name = $name;
        $u->save();
        return $u;
    }

    public function testFieldNames(): void
    {
        $student1 = $this->newStudent('T626C_Student1', '07090002', 'First Student');

        $students = Doctrine_Query::create()
      ->from('T626C_Student1 s INDEXBY s.id')
      ->execute(array(), Doctrine_Core::HYDRATE_ARRAY);
        $this->assertArrayHasKey('07090002', $students);
    }

    public function testColNames(): void
    {
        $student1 = $this->newStudent('T626C_Student2', '07090002', 'First Student');

        $students = Doctrine_Query::create()
      ->from('T626C_Student2 s INDEXBY s.id')
      ->execute(array(), Doctrine_Core::HYDRATE_ARRAY);
        $this->assertArrayHasKey('07090002', $students);
    }
}


/**
 * @property int|string|null $id
 * @property string|null $name
 */
class T626C_Student1 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('T626C_Student_record_1');

        $this->hasColumn('s_id as id', 'varchar', 30, array(  'primary' => true,));
        $this->hasColumn('s_name as name', 'varchar', 50, array());
    }
}

/**
 * @property int|string|null $id
 * @property string|null $name
 */
class T626C_Student2 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('T626C_Student_record_2');

        $this->hasColumn('id', 'varchar', 30, array(  'primary' => true,));
        $this->hasColumn('name', 'varchar', 50, array());
    }
}
