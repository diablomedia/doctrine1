<?php

// Hydrated records provide the property and array access formerly offered by value holders.
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_ValueHolderTestCase extends Doctrine_UnitTestCase
{
    public function testGetSet(): void
    {
        $user         = new User();
        $user['name'] = 'first';
        $this->assertSame('first', $user->name);
        $user->name = 'second';
        $this->assertSame('second', $user['name']);
        $this->assertSame('second', $user->get('name'));
    }

    public function testSimpleQuery(): void
    {
        $q = new Doctrine_Query($this->connection);
        $q->from('User');
        $users = $q->execute(array(), Doctrine_Core::HYDRATE_RECORD);
        $this->assertCount(8, $users);
    }
    public function testQueryWithOneToManyRelation(): void
    {
        $q = new Doctrine_Query($this->connection);
        $q->from('User.Phonenumber');
        $users = $q->execute(array(), Doctrine_Core::HYDRATE_RECORD);
        $this->assertCount(8, $users);
        $this->assertInstanceOf(User::class, $users[0]);
        $this->assertInstanceOf(User::class, $users[3]);
        $this->assertInstanceOf(User::class, $users[7]);

        $this->assertCount(1, $users[0]->Phonenumber);
        $this->assertCount(3, $users[1]->Phonenumber);
        $this->assertCount(1, $users[2]->Phonenumber);
        $this->assertCount(1, $users[3]->Phonenumber);
        $this->assertCount(3, $users[4]->Phonenumber);
    }

    public function testDelete(): void
    {
        $row = Doctrine_Query::create()->from('User')->fetchOne(array(), Doctrine_Core::HYDRATE_ARRAY);
        $this->assertIsArray($row);
        $this->assertFalse(is_callable(array($row, 'delete')));
    }

    public function testSave(): void
    {
        $row = Doctrine_Query::create()->from('User')->fetchOne(array(), Doctrine_Core::HYDRATE_ARRAY);
        self::assertIsArray($row);
        $row['name'] = 'changed';
        $this->assertFalse(is_callable(array($row, 'save')));
        $reloaded = $this->objTable->find($row['id']);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertSame('zYne', $reloaded->name);
    }
}
