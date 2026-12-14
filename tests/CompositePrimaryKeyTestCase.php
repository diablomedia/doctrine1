<?php
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_CompositePrimaryKeyTestCase extends Doctrine_UnitTestCase
{
    public function testBothForeignKeysIdentifyTheAssociation(): void
    {
        $table = $this->conn->getTable('CPK_Association');
        $this->assertSame(array('test1_id', 'test2_id'), $table->getIdentifier());
    }

    public function testFindAndDeleteMatchBothPartsOfTheKey(): void
    {
        foreach (array('CPK_Test', 'CPK_Test2') as $model) {
            $this->conn->getTable($model)->create(array('name' => 'first'))->save();
            $this->conn->getTable($model)->create(array('name' => 'second'))->save();
        }

        $table = $this->conn->getTable('CPK_Association');
        foreach (array(array(1, 1), array(1, 2), array(2, 2)) as [$first, $second]) {
            $table->create(array('test1_id' => $first, 'test2_id' => $second))->save();
        }
        $this->conn->clear();

        $link = $table->find(array(1, 2));
        self::assertInstanceOf(CPK_Association::class, $link);
        $this->assertSame(array('test1_id' => 1, 'test2_id' => 2), $link->identifier());
        $link->delete();
        $this->conn->clear();

        $this->assertFalse($table->find(array(1, 2)));
        $this->assertInstanceOf(CPK_Association::class, $table->find(array(1, 1)));
        $this->assertInstanceOf(CPK_Association::class, $table->find(array(2, 2)));
    }

    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables   = array();
        $this->tables[] = 'CPK_Test';
        $this->tables[] = 'CPK_Test2';
        $this->tables[] = 'CPK_Association';

        parent::prepareTables();
    }
}
