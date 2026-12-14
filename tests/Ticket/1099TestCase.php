<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1099TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['T1099_Page'];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $page       = new T1099_Page();
        $page->type = 'page';
        $tree       = $page->getTable()->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $tree);
        $tree->createRoot($page);

        $subPage = new T1099_SubPage();
        $subPage->getNode()->insertAsLastChildOf($page);
    }

    public function testCAINestedSet(): void
    {
        $child = Doctrine_Query::create()
           ->from('T1099_Page p')
           ->where('p.type = \'subpage\'')
           ->fetchOne();
        self::assertInstanceOf(T1099_Page::class, $child);

        $this->assertEquals('T1099_SubPage', get_class($child));
        $this->assertNotEquals(false, $child->getNode()->getParent());
    }
}

/**
 * @property string|null $type
 */
class T1099_Page extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('pages');
        $this->hasColumn('id', 'integer', 15, ['autoincrement' => true, 'primary' => true, 'notnull' => true]);
        $this->hasColumn('type', 'string', 10);
    }

    public function setUp()
    {
        $this->actAs('Doctrine_Template_NestedSet');
        $this->setSubclasses([
            'T1099_SubPage' => ['type' => 'subpage'],
        ]);
        parent::setUp();
    }
}

class T1099_SubPage extends T1099_Page {}
