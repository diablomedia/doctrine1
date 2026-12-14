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
 * Doctrine_Ticket_DC317TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_DC317TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Ticket_DC317_Page';
        parent::prepareTables();
    }

    public function testTest(): void
    {
        $page        = new Ticket_DC317_Page();
        $page->topic = 'my-topic';
        $page->title = 'My Title';
        $page->save();

        $tree = Doctrine::getTable('Ticket_DC317_Page')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $tree);
        $tree->createRoot($page);

        $this->assertEquals('my-topic', $page->topic);

        $tree = $tree->fetchTree(array('root_id' => 'my-topic'));
        $this->assertInstanceOf(Doctrine_Collection::class, $tree);
    }

    #[\PHPUnit\Framework\Attributes\TestWith(array('my-topic'))]
    #[\PHPUnit\Framework\Attributes\TestWith(array('007'))]
    public function testInsertingAndMovingChildrenPreservesStringRoot(string $topic): void
    {
        $tree = $this->conn->getTable('Ticket_DC317_Page')->getTree();
        self::assertInstanceOf(Doctrine_Tree_NestedSet::class, $tree);

        $root        = new Ticket_DC317_Page();
        $root->topic = $topic;
        $root->title = 'Root';
        $tree->createRoot($root);

        $first        = new Ticket_DC317_Page();
        $first->title = 'First';
        $firstNode    = $first->getNode();
        self::assertInstanceOf(Doctrine_Node_NestedSet::class, $firstNode);
        $firstNode->insertAsLastChildOf($root);
        $first->refresh();
        $this->assertSame($topic, $first->topic);

        $root->refresh();
        $second        = new Ticket_DC317_Page();
        $second->title = 'Second';
        $secondNode    = $second->getNode();
        self::assertInstanceOf(Doctrine_Node_NestedSet::class, $secondNode);
        $secondNode->insertAsLastChildOf($root);
        $secondNode->moveAsPrevSiblingOf($first);

        $pages = $tree->fetchTree(array('root_id' => $topic), Doctrine_Core::HYDRATE_ARRAY);
        self::assertIsArray($pages);
        $this->assertSame(array('Root', 'Second', 'First'), array_column($pages, 'title'));
        $this->assertSame(array(1, 2, 4), array_column($pages, 'lft'));
        $this->assertSame(array(6, 3, 5), array_column($pages, 'rgt'));
    }
}

/**
 * @property string|null $title
 * @property string|null $topic
 */
class Ticket_DC317_Page extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('topic', 'string', 32, array(
             'type'    => 'string',
             'notnull' => true,
             'length'  => '32',
             ));
        $this->hasColumn('title', 'string', 255, array(
             'type'    => 'string',
             'notnull' => true,
             'length'  => '255',
             ));

        $this->option('type', 'InnoDB');
        $this->option('collate', 'utf8_unicode_ci');
        $this->option('charset', 'utf8');
    }

    public function setUp()
    {
        $nestedset0 = new Doctrine_Template_NestedSet(array(
             'hasManyRoots'   => true,
             'rootColumnName' => 'topic',
             ));
        $this->actAs($nestedset0);
    }
}
