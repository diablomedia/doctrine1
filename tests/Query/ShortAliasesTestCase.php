<?php
#[\PHPUnit\Framework\Attributes\Group('query')]
class Doctrine_Query_ShortAliasesTestCase extends Doctrine_UnitTestCase
{
    /**
    public function testShortAliasesWithSingleComponent() {
        $q = new Doctrine_Query();

        $q->select('u.name')->from('User u');

        $this->assertEquals($q->getSqlQuery(), 'SELECT e.id AS e__id, e.name AS e__name FROM entity e WHERE (e.type = 0)');
    }
    */
    public function testShortAliasesWithOneToManyLeftJoin(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name, p.id')->from('User u LEFT JOIN u.Phonenumber p');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, p.id AS p__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());

        $users = $q->execute();

        $this->assertCount(8, $users);
    }

    public function testQuoteEncapedDots(): void
    {
        $q = new Doctrine_Query();
        $q->select("CONCAT('testing.dot\'\"s.inquotes', p.id, '\'\"') as test, u.name")->from('User u LEFT JOIN u.Phonenumber p');
        $this->assertEquals("SELECT e.id AS e__id, e.name AS e__name, CONCAT('testing.dot\'\"s.inquotes', p.id, '\'\"') AS e__0 FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)", $q->getSqlQuery());
    }
}
