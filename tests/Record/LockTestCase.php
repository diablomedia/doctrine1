<?php

#[\PHPUnit\Framework\Attributes\Group('record')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Record_LockTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = Rec1::class;
        $this->tables[] = Rec2::class;
        parent::prepareTables();
    }

    public function prepareData(): void {}

    public function testDeleteRecords(): void
    {
        $rec1                   = new Rec1();
        $rec1->first_name       = 'Some name';
        $rec1->Account          = new Rec2();
        $rec1->Account->address = 'Some address';
        $rec1->save();

        $rec1->delete();
        $this->assertFalse($rec1->exists());
    }
}
