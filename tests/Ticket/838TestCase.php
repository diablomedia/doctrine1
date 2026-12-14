<?php
/**
 * Doctrine_Ticket_838TestCase
 *
 * @package     Doctrine
 * @author      Jani Hartikainen <firstname at codeutopia net>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @version     $Revision$
 */

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_838TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'NestedSetTest_SingleRootNode';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    /**
     * Test that the old root is placed correctly under the new root
     */
    public function testMoveRoot(): void
    {
        $node       = new NestedSetTest_SingleRootNode();
        $node->name = 'oldroot';
        $tree       = $this->conn->getTable('NestedSetTest_SingleRootNode')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $tree);
        $tree->createRoot($node);

        $oldRoot = $node->copy();
        // detach the node, so that it can be inserted as a new node
        $oldRoot->getNode()->detach();

        $node->getNode()->delete();

        $this->assertTrue($oldRoot !== $node);
        $this->assertEquals(0, $oldRoot['lft']);
        $this->assertEquals(0, $oldRoot['rgt']);
        $this->assertEquals(0, $oldRoot['level']);

        $newRoot       = new NestedSetTest_SingleRootNode();
        $newRoot->name = 'newroot';
        $tree->createRoot($newRoot);
        $this->assertEquals(1, $newRoot['lft']);
        $this->assertEquals(2, $newRoot['rgt']);
        $this->assertEquals(0, $newRoot['level']);

        $oldRoot->getNode()->insertAsFirstChildOf($newRoot);

        $this->assertEquals(2, $oldRoot['lft']);
        $this->assertEquals(3, $oldRoot['rgt']);
        $this->assertEquals(1, $oldRoot['level']);

        $newRoot->refresh();

        $this->assertEquals(1, $newRoot['lft']);
        $this->assertEquals(4, $newRoot['rgt']);
        $this->assertEquals(0, $newRoot['level']);

        $children = $newRoot->getNode()->getChildren();
        $oldRoot  = $children[0];

        $this->assertEquals(2, $oldRoot['lft']);
        $this->assertEquals(3, $oldRoot['rgt']);
        $this->assertEquals(1, $oldRoot['level']);
    }
}
