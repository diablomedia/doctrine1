<?php
class Doctrine_CompositePrimaryKeyTestCase extends Doctrine_UnitTestCase
{
    public function testBothForeignKeysIdentifyTheAssociation(): void
    {
        $table = $this->conn->getTable('CPK_Association');
        $this->assertSame(['test1_id', 'test2_id'], $table->getIdentifier());
    }

    public function prepareData()
    {
    }

    public function prepareTables()
    {
        $this->tables   = array();
        $this->tables[] = 'CPK_Test';
        $this->tables[] = 'CPK_Test2';
        $this->tables[] = 'CPK_Association';

        parent::prepareTables();
    }
}
