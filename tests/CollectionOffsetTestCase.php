<?php

#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_CollectionOffsetTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testExpand(): void
    {
        $this->objTable->setAttribute(Doctrine_Core::ATTR_COLL_LIMIT, 3);
        $collection = new Doctrine_Collection_Offset($this->objTable);
        $this->assertSame(3, $collection->getLimit());

        foreach (array(0, 6, 3) as $offset) {
            $page = Doctrine_Query::create()->from('User u')->orderBy('u.id')
                ->limit($collection->getLimit())->offset($offset)->execute();
            foreach ($page as $i => $user) {
                $collection[$offset + $i] = $user;
            }
        }

        $this->assertCount(8, $collection);
        $this->assertSame('Edward Furlong', $collection[7]->name);
        $this->assertSame(Doctrine_Record::STATE_CLEAN, $collection[3]->state());
    }

    public function testGetIterator(): void
    {
        $collection = new Doctrine_Collection_Offset($this->objTable);
        $collection->setData($this->conn->query('FROM User')->getData());
        $iterator = $collection->getIterator();
        $this->assertInstanceOf(Doctrine_Collection_Iterator_Expandable::class, $iterator);
        $iterator->rewind();
        for ($i = 0; $i < 8; ++$i) {
            $this->assertTrue($iterator->valid());
            $this->assertSame($collection[$i], $iterator->current());
            $iterator->next();
        }
    }
}
