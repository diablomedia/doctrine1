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
class Doctrine_NestedSet_TimestampableMultiRootTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'NestedSet_Timestampable_MultiRootNode';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }


    public function testSavingNewRecordWithRootIdWorks(): void
    {
        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_USE_DQL_CALLBACKS, true);
        $node            = new NestedSet_Timestampable_MultiRootNode();
        $node->name      = 'root';
        $node->root_id   = 42;
        $child1          = new NestedSet_Timestampable_MultiRootNode();
        $child1->name    = 'node1';
        $child1->root_id = 42;
        $node2           = new NestedSet_Timestampable_MultiRootNode();
        $node2->name     = 'node2';
        $node2->root_id  = 42;
        //try {
        $treeMngr = $this->conn->getTable('NestedSet_Timestampable_MultiRootNode')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $treeMngr);
        $treeMngr->createRoot($node);
        $this->assertEquals(1, $node['lft']);
        $this->assertEquals(2, $node['rgt']);
        $this->assertNotEquals(null, $node['created_at']);
        $this->assertNotEquals(null, $node['updated_at']);
        $child1->name = 'child1';
        $child1->getNode()->insertAsLastChildOf($node);

        $node->refresh(); // ! updates lft/rgt
        // test insertion
        $this->assertEquals(2, $child1->lft);
        $this->assertEquals(3, $child1->rgt);
        $this->assertEquals(1, $child1->level);
        // test node has been shifted
        $this->assertEquals(1, $node->lft);
        $this->assertEquals(4, $node->rgt);
        $this->assertEquals(0, $node->level);

        $node->getNode()->delete();
        //} catch (Exception $e) {
        //    $this->fail();
        //}
    }
}
