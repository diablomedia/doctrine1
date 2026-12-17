<?php

/*
 *  $Id$
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 * A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 * OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 * LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 * DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 * THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 * (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 *
 * This software consists of voluntary contributions made by many individuals
 * and is licensed under the LGPL. For more information, see
 * <http://www.doctrine-project.org>.
 */

/**
 * Doctrine_Record_State_TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('nestedset')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_NestedSet_MultiRootTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'NestedSet_MultiRootNode';
        parent::prepareTables();
    }

    public function prepareData(): void {}

    public function testSavingNewRecordAsRootWithoutRootIdThrowsException(): void
    {
        $node       = new NestedSet_MultiRootNode();
        $node->name = 'root';
        $this->expectException(Doctrine_Tree_Exception::class);
        $treeMngr = $this->conn->getTable('NestedSet_MultiRootNode')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $treeMngr);
        $treeMngr->createRoot($node);
    }

    public function testSavingNewRecordWithRootIdWorks(): void
    {
        $node          = new NestedSet_MultiRootNode();
        $node->name    = 'root';
        $node->root_id = 42;
        $treeMngr      = $this->conn->getTable('NestedSet_MultiRootNode')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $treeMngr);
        $treeMngr->createRoot($node);
        $this->assertEquals(1, $node['lft']);
        $this->assertEquals(2, $node['rgt']);
        $node->getNode()->delete();
    }

    public function testSavingPersistentRecordAsRootAssignsIdToRootId(): void
    {
        $node       = new NestedSet_MultiRootNode();
        $node->name = 'root';
        $node->save();
        $treeMngr = $this->conn->getTable('NestedSet_MultiRootNode')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $treeMngr);
        $treeMngr->createRoot($node);
        $this->assertEquals(1, $node['lft']);
        $this->assertEquals(2, $node['rgt']);
        $this->assertEquals($node->id, $node->root_id);
        $node->getNode()->delete();
    }

    public function testSaveMultipleRootsWithChildren(): void
    {
        $root1       = new NestedSet_MultiRootNode();
        $root1->name = 'root1';
        $root1->save();
        $treeMngr = $this->conn->getTable('NestedSet_MultiRootNode')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $treeMngr);
        $treeMngr->createRoot($root1);
        $this->assertEquals(1, $root1['lft']);
        $this->assertEquals(2, $root1['rgt']);
        $this->assertEquals($root1->id, $root1->root_id);

        $root2       = new NestedSet_MultiRootNode();
        $root2->name = 'root';
        $root2->save();
        $treeMngr = $this->conn->getTable('NestedSet_MultiRootNode')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $treeMngr);
        $treeMngr->createRoot($root2);
        $this->assertEquals(1, $root2['lft']);
        $this->assertEquals(2, $root2['rgt']);
        $this->assertEquals($root2->id, $root2->root_id);

        // now a child for root1
        $child1       = new NestedSet_MultiRootNode();
        $child1->name = 'child1';
        $child1->getNode()->insertAsLastChildOf($root1);

        $root1->refresh(); // ! updates lft/rgt
        // test insertion
        $this->assertEquals(2, $child1->lft);
        $this->assertEquals(3, $child1->rgt);
        $this->assertEquals(1, $child1->level);
        // test root1 has been shifted
        $this->assertEquals(1, $root1->lft);
        $this->assertEquals(4, $root1->rgt);
        $this->assertEquals(0, $root1->level);

        // now a child for root2
        $child2       = new NestedSet_MultiRootNode();
        $child2->name = 'child2';
        $child2->getNode()->insertAsLastChildOf($root2);

        $root2->refresh(); // ! updates lft/rgt
        // test insertion
        $this->assertEquals(2, $child2->lft);
        $this->assertEquals(3, $child2->rgt);
        $this->assertEquals(1, $child2->level);
        // test root2 has been shifted
        $this->assertEquals(1, $root2->lft);
        $this->assertEquals(4, $root2->rgt);
        $this->assertEquals(0, $root2->level);

        // query some
        $root1Id = $root1->id;
        $root2Id = $root2->id;
        self::assertNotNull($root1Id);
        self::assertNotNull($root2Id);
        $this->conn->getTable('NestedSet_MultiRootNode')->clear();
        // check the root1 child
        $treeMngr = $this->conn->getTable('NestedSet_MultiRootNode')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $treeMngr);
        $root1 = $treeMngr->fetchRoot($root1Id);
        $desc  = $root1->getNode()->getDescendants();
        $this->assertTrue($desc !== false);
        $this->assertCount(1, $desc);
        $this->assertEquals('child1', $desc[0]['name']);
        $this->assertEquals(1, $desc[0]['level']);
        // check the root2 child
        $root2 = $treeMngr->fetchRoot($root2Id);
        $desc  = $root2->getNode()->getDescendants();
        $this->assertTrue($desc !== false);
        $this->assertCount(1, $desc);
        $this->assertEquals('child2', $desc[0]['name']);
        $this->assertEquals(1, $desc[0]['level']);
    }

    public function testMovingASubtreeBetweenRootsPreservesPreOrderAndLevels(): void
    {
        $tree = $this->conn->getTable(NestedSet_MultiRootNode::class)->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $tree);
        $source = new NestedSet_MultiRootNode();
        $target = new NestedSet_MultiRootNode();
        foreach (['source' => $source, 'target' => $target] as $name => $root) {
            $root->name = $name;
            $root->save();
            $tree->createRoot($root);
        }

        $branch = new NestedSet_MultiRootNode();
        $branch->name = 'branch';
        $branchNode = $branch->getNode();
        self::assertInstanceOf(Doctrine_Node_NestedSet::class, $branchNode);
        $branchNode->insertAsFirstChildOf($source);
        $leaf = new NestedSet_MultiRootNode();
        $leaf->name = 'leaf';
        $leafNode = $leaf->getNode();
        self::assertInstanceOf(Doctrine_Node_NestedSet::class, $leafNode);
        $leafNode->insertAsFirstChildOf($branch);
        $branch->refresh();
        $branchNode->moveAsLastChildOf($target);
        $source->refresh();
        $target->refresh();
        $leaf->refresh();

        self::assertSame(2, $source->rgt);
        self::assertSame($target->id, $leaf->root_id);
        self::assertSame(2, $leafNode->getLevel());

        // A node with no stored level counts its ancestors within its own root.
        $partial = new class ($leaf->getTable()) extends NestedSet_MultiRootNode {
            public function contains($offset): bool
            {
                return $offset !== 'level' && parent::contains($offset);
            }
        };
        $partial->hydrate(['lft' => $leaf->lft, 'rgt' => $leaf->rgt, 'root_id' => $leaf->root_id]);
        self::assertSame(2, (new Doctrine_Node_NestedSet($partial, []))->getLevel());

        // The legacy current() calls a missing setLevel(). Isolate traversal and depth filtering.
        $iterator = new class ($target, ['depth' => 1]) extends Doctrine_Node_NestedSet_PreOrderIterator {
            public function current(): Doctrine_Record
            {
                return $this->collection->get($this->key);
            }
        };
        $first = $iterator->next();
        self::assertInstanceOf(NestedSet_MultiRootNode::class, $first);
        self::assertSame('branch', $first->name);
        self::assertSame(1, $iterator->level);
        self::assertFalse($iterator->next());
    }
}
