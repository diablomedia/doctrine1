<?php
/*
 * Created on Jul 01, 2008
 *
 * by Stefan Klug ( stefan.klug (at) gmail.com )
 */

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1195TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables   = array();
        $this->tables[] = 'T1195_Item';
        $this->tables[] = 'T1195_Ref';

        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $item       = new T1195_Item();
        $item->col1 = 'a';
        $item->col2 = 'a';
        $item->save();

        $item       = new T1195_Item();
        $item->col1 = 'a';
        $item->col2 = 'b';
        $item->save();

        $item       = new T1195_Item();
        $item->col1 = 'b';
        $item->col2 = 'a';
        $item->save();

        $item       = new T1195_Item();
        $item->col1 = 'b';
        $item->col2 = 'b';
        $item->save();

        $ref       = new T1195_Ref();
        $ref->Item = $item;
        $ref->save();

        $ref       = new T1195_Ref();
        $ref->Item = $item;
        $ref->save();
    }

    public function testRawSQLaddWhere(): void
    {
        //this checks for an error in parseDqlQueryPart

        $query = new Doctrine_RawSql();
        $q     = $query->select('{i.*}')
                ->addComponent('i', 'T1195_Item i')
                ->from('items i')
                ->addWhere('i.col1 = ?', 'a')
                ->addWhere('i.col2 = ?', 'a');

        $res = $q->execute();

        $this->assertEquals(1, $res->count());
    }

    public function testRawSQLDistinct(): void
    {
        $q = new Doctrine_RawSql();
        $q = $q->select('{i.*}')
                ->addComponent('i', 'T1195_Item i')
                ->from('ref r')
                ->leftJoin('items i ON r.item_id=i.id');


        $res = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);
        $this->assertEquals(2, sizeof($res));

        $q->distinct();
        $res = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);
        $this->assertEquals(1, sizeof($res));
    }

    public function testRawSQLCount(): void
    {
        $q = new Doctrine_RawSql();
        $q = $q->select('{i.*}')
                ->addComponent('i', 'T1195_Item i')
                ->from('items i');

        if (!method_exists($q, 'count')) {
            $this->fail("The query doesn't have a count() method");
            return;
        }

        $res = $q->count();
        $this->assertEquals(4, $res);
    }
}

/**
 * @property string|null $col1
 * @property string|null $col2
 */
class T1195_Item extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('items');
        $this->hasColumn('id', 'integer', null, array('autoincrement' => true, 'primary' => true, 'notnull' => true));
        $this->hasColumn('col1', 'string', 10);
        $this->hasColumn('col2', 'string', 10);
    }
}

/**
 * @property T1195_Item $Item
 */
class T1195_Ref extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('ref');
        $this->hasColumn('id', 'integer', null, array('autoincrement' => true, 'primary' => true, 'notnull' => true));
        $this->hasColumn('item_id', 'integer', null);
    }

    public function setUp()
    {
        $this->hasOne('T1195_Item as Item', array('local' => 'item_id', 'foreign' => 'id'));
    }
}
