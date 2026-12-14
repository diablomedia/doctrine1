<?php

#[\PHPUnit\Framework\Attributes\Group('relation')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Relation_ManyToManyTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('JC1', 'JC2', 'JC3', 'RTC1', 'RTC2', 'M2MTest', 'M2MTest2');
        parent::prepareTables();
    }

    public function testManyToManyRelationWithAliasesAndCustomPKs(): void
    {
        $component = new M2MTest2();

        $rel = $component->getTable()->getRelation('RTC5');
        $this->assertInstanceOf(Doctrine_Relation_Association::class, $rel);

        $this->assertInstanceOf(Doctrine_Collection::class, $component->RTC5);

        $rel = $component->getTable()->getRelation('JC3');
        $this->assertEquals('oid', $rel->getLocal());
    }
    public function testJoinComponent(): void
    {
        $component = new JC3();

        try {
            $rel = $component->getTable()->getRelation('M2MTest2');
        } catch (Doctrine_Exception $e) {
            $this->fail($e->getMessage());
        }
        $this->assertEquals('oid', $rel->getForeign());
    }

    public function testManyToManyRelationFetchingWithAliasesAndCustomPKs2(): void
    {
        $q = new Doctrine_Query();

        $q->from('M2MTest2 m INNER JOIN m.JC3');
        $this->assertCount(0, $q->execute());
    }
    public function testManyToManyHasRelationWithAliases4(): void
    {
        $component = new M2MTest();
        $this->assertFalse($component->exists());
    }

    public function testManyToManyHasRelationWithAliases3(): void
    {
        $component = new M2MTest();

        $rel = $component->getTable()->getRelation('RTC3');
        $this->assertInstanceOf(Doctrine_Relation_Association::class, $rel);

        $this->assertInstanceOf(Doctrine_Collection::class, $component->RTC3);
    }


    public function testManyToManyHasRelationWithAliases(): void
    {
        $component = new M2MTest();

        $rel = $component->getTable()->getRelation('RTC1');
        $this->assertInstanceOf(Doctrine_Relation_Association::class, $rel);

        $this->assertInstanceOf(Doctrine_Collection::class, $component->RTC1);
    }

    public function testManyToManyHasRelationWithAliases2(): void
    {
        $component = new M2MTest();

        $rel = $component->getTable()->getRelation('RTC2');
        $this->assertInstanceOf(Doctrine_Relation_Association::class, $rel);

        $this->assertInstanceOf(Doctrine_Collection::class, $component->RTC1);
    }


    public function testManyToManyRelationSaving(): void
    {
        $component = new M2MTest();

        $component->RTC1[0]->name = '1';
        $component->RTC1[1]->name = '2';
        $component->name          = '2';

        $count = $this->connection->count();

        $component->save();

        $this->assertEquals($this->connection->count(), ($count + 5));

        $this->assertEquals(2, $component->RTC1->count());

        $component = $component->getTable()->find($component->id);
        self::assertInstanceOf(M2MTest::class, $component);

        $this->assertEquals(2, $component->RTC1->count());

        // check that it doesn't matter saving the other M2M components as well

        $component->RTC2[0]->name = '1';
        $component->RTC2[1]->name = '2';

        $count = $this->connection->count();

        $component->save();

        $this->assertEquals($this->connection->count(), ($count + 4));

        $this->assertEquals(2, $component->RTC2->count());

        $component = $component->getTable()->find($component->id);
        self::assertInstanceOf(M2MTest::class, $component);

        $this->assertEquals(2, $component->RTC2->count());
    }

    private function insertComponent(): void
    {
        $component = new M2MTest();

        $component->RTC1[0]->name = '1';
        $component->RTC1[1]->name = '2';
        $component->name          = '2';
        $component->save();
        $component->RTC2[0]->name = '1';
        $component->RTC2[1]->name = '2';
        $component->save();
        $this->conn->clear();
    }

    public function testManyToManyRelationSaving2(): void
    {
        $this->insertComponent();
        $component = new M2MTest();

        $component->RTC2[0]->name = '1';
        $component->RTC2[1]->name = '2';
        $component->name          = '2';

        $count = $this->connection->count();

        $component->save();

        $this->assertEquals($this->connection->count(), ($count + 5));

        $this->assertEquals(2, $component->RTC2->count());

        $component = $component->getTable()->find($component->id);
        self::assertInstanceOf(M2MTest::class, $component);

        $this->assertEquals(2, $component->RTC2->count());

        // check that it doesn't matter saving the other M2M components as well

        $component->RTC1[0]->name = '1';
        $component->RTC1[1]->name = '2';

        $count = $this->connection->count();

        $component->save();

        $this->assertEquals($this->connection->count(), ($count + 3));

        $this->assertEquals(2, $component->RTC1->count());

        $component = $component->getTable()->find($component->id);
        self::assertInstanceOf(M2MTest::class, $component);

        $this->assertEquals(2, $component->RTC1->count());
    }

    public function testManyToManySimpleUpdate(): void
    {
        $this->insertComponent();
        $component = $this->connection->getTable('M2MTest')->find(1);
        self::assertInstanceOf(M2MTest::class, $component);

        $this->assertEquals(2, $component->name);

        $component->name = 'changed name';

        $component->save();

        $this->assertEquals('changed name', $component->name);
        $this->conn->clear();
        $reloaded = $this->conn->getTable('M2MTest')->find(1);
        self::assertInstanceOf(M2MTest::class, $reloaded);
        $this->assertSame('changed name', $reloaded->name);
    }
}
