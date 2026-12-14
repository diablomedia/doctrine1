<?php
#[\PHPUnit\Framework\Attributes\Group('query')]
class Doctrine_Query_ShortAliasesTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testShortAliasesWithSingleComponent(): void
    {
        $q = $this->query->select('u.name')->from('User u');

        $this->assertSame('SELECT e.id AS e__id, e.name AS e__name FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertSame(['zYne'], array_column($q->where('u.id = ?', 4)->fetchArray(), 'name'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testShortAliasesWithOneToManyLeftJoin(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name, p.id')->from('User u LEFT JOIN u.Phonenumber p');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, p.id AS p__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());

        $users = $q->execute();

        $this->assertCount(8, $users);
        $phones = array_column($users->toArray(), 'Phonenumber', 'name');
        $this->assertCount(3, $phones['Arnold Schwarzenegger']);
        $this->assertCount(1, $phones['zYne']);
    }

    public function testQuoteEncapedDots(): void
    {
        $q = new Doctrine_Query();
        $q->select("CONCAT('testing.dot\'\"s.inquotes', p.id, '\'\"') as test, u.name")->from('User u LEFT JOIN u.Phonenumber p');
        $this->assertEquals("SELECT e.id AS e__id, e.name AS e__name, CONCAT('testing.dot\'\"s.inquotes', p.id, '\'\"') AS e__0 FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)", $q->getSqlQuery());
    }
}
