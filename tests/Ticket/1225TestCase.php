<?php
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1225TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Ticket_1225_Tree');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testMoveAsSameNodeThrowsException(): void
    {
        $root1 = $this->createRoot();
        $this->expectException(Doctrine_Tree_Exception::class);
        $root1->getNode()->moveAsPrevSiblingOf($root1);
    }

    public function testMoveAsNextSiblingOfRejectsSelf(): void
    {
        $root1 = $this->createRoot();
        $this->expectException(Doctrine_Tree_Exception::class);
        $root1->getNode()->moveAsNextSiblingOf($root1);
    }

    public function testMoveAsFirstChildOfRejectsSelf(): void
    {
        $root1 = $this->createRoot();
        $this->expectException(Doctrine_Tree_Exception::class);
        $root1->getNode()->moveAsFirstChildOf($root1);
    }

    public function testMoveAsLastChildOfRejectsSelf(): void
    {
        $root1 = $this->createRoot();
        $this->expectException(Doctrine_Tree_Exception::class);
        $root1->getNode()->moveAsLastChildOf($root1);
    }

    private function createRoot(): Ticket_1225_Tree
    {
        $root       = new Ticket_1225_Tree();
        $root->name = 'Name 1';
        $root->getTable()->getTree()->createRoot($root);
        return $root;
    }
}

/**
 * @property string|null $name
 */
class Ticket_1225_Tree extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string');

        $this->actAs('NestedSet');
    }
}
