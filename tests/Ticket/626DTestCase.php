<?php

/**
 * Doctrine_Ticket_626DTestCase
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
class Doctrine_Ticket_626DTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('T626D_Student1');
        parent::prepareTables();
    }

    /** @param class-string<T626D_Student1> $cls */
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
        $student1 = $this->newStudent('T626D_Student1', '07090002', 'First Student');

        $student = Doctrine_Core::getTable('T626D_Student1')->find('07090002');
        $this->assertInstanceOf(T626D_Student1::class, $student);
    }
}


/**
 * @property int|string|null $id
 * @property string|null $name
 */
class T626D_Student1 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('T626D_Student_record_1');

        $this->hasColumn('s_id as id', 'varchar', 30, array(  'primary' => true,));
        $this->hasColumn('s_name as name', 'varchar', 50, array());
    }
}
