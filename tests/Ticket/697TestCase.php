<?php
/**
 * Doctrine_Ticket_697TestCase
 *
 * @package     Doctrine
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_697TestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('T697_Person', 'T697_User');
        parent::prepareTables();
    }

    public function testIdsAreSetWhenSavingSubclassInstancesInCTI(): void
    {
        $p         = new T697_Person();
        $p['name'] = 'Rodrigo';
        $p->save();
        $this->assertEquals(1, $p->id);

        $u             = new T697_User();
        $u['name']     = 'Fernandes';
        $u['password'] = 'Doctrine RULES';
        $u->save();
        $this->assertEquals(2, $u->id);
    }
}

/**
 * @property int|string|null $id
 */
class T697_Person extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 30);
    }
}

//Class table inheritance
class T697_User extends T697_Person
{
    public function setTableDefinition()
    {
        $this->hasColumn('password', 'string', 30);
    }
}
