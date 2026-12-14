<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
class Doctrine_Ticket_932TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables()
    {
        $this->tables[] = 'UserNoAutoIncrement';
        parent::prepareTables();
    }

    public function prepareData()
    {
    }

    public function testInit(): void
    {
        $this->dbh  = new Doctrine_Adapter_Mock('pgsql');
        $this->conn = Doctrine_Manager::getInstance()->openConnection($this->dbh);
        $this->assertEquals(Doctrine_Core::IDENTIFIER_NATURAL, $this->conn->getTable('UserNoAutoIncrement')->getIdentifierType());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testCreateNewUserNoAutoIncrement(): void
    {
        $newUser               = new UserNoAutoIncrement();
        $newUser->id           = 1;
        $newUser->display_name = 'Mah Name';
        $newUser->save();
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $newUser->state());
        $this->assertEquals(1, $newUser->id);
        $this->conn->clear();
        $this->assertSame('Mah Name', $this->conn->getTable('UserNoAutoIncrement')->find(1)->display_name);
    }
}

class UserNoAutoIncrement extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array('primary' => true, 'autoincrement' => false, 'notnull' => true));
        $this->hasColumn('display_name', 'string', 255, array('notnull' => true));
    }
}
