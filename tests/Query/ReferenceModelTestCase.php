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
 * Doctrine_Query_ReferenceModelTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('query')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Query_ReferenceModelTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Forum_Category');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $category = new Forum_Category();

        $category->name                                 = 'Root';
        $category->Subcategory[0]->name                 = 'Sub 1';
        $category->Subcategory[1]->name                 = 'Sub 2';
        $category->Subcategory[0]->Subcategory[0]->name = 'Sub 1 Sub 1';
        $category->Subcategory[0]->Subcategory[1]->name = 'Sub 1 Sub 2';
        $category->Subcategory[1]->Subcategory[0]->name = 'Sub 2 Sub 1';
        $category->Subcategory[1]->Subcategory[1]->name = 'Sub 2 Sub 2';

        $this->connection->flush();
    }

    public function testInitializeData(): void
    {
        $category = $this->conn->getTable('Forum_Category')->find(1);
        self::assertInstanceOf(Forum_Category::class, $category);

        $this->assertEquals('Root', $category->name);
        $this->assertCount(2, $category->Subcategory);
        $this->assertEqualsCanonicalizing(array('Sub 1', 'Sub 2'), array_column($category->Subcategory->toArray(), 'name'));
        foreach ($category->Subcategory as $child) {
            $this->assertEqualsCanonicalizing(
                array($child->name . ' Sub 1', $child->name . ' Sub 2'),
                array_column($child->Subcategory->toArray(), 'name')
            );
        }
    }

    public function testSelfReferencingWithNestedOrderBy(): void
    {
        $query = new Doctrine_Query();

        $query->from('Forum_Category.Subcategory.Subcategory');
        $query->orderby('Forum_Category.id ASC, Forum_Category.Subcategory.name DESC, Forum_Category.Subcategory.Subcategory.name ASC');

        $coll = $query->execute();

        $category = $coll[0];

        $this->assertEquals('Root', $category->name);
        $this->assertEquals('Sub 2', $category->Subcategory[0]->name);
        $this->assertEquals('Sub 1', $category->Subcategory[1]->name);
        $this->assertEquals('Sub 1 Sub 1', $category->Subcategory[1]->Subcategory[0]->name);
        $this->assertEquals('Sub 1 Sub 2', $category->Subcategory[1]->Subcategory[1]->name);
        $this->assertEquals('Sub 2 Sub 1', $category->Subcategory[0]->Subcategory[0]->name);
        $this->assertEquals('Sub 2 Sub 2', $category->Subcategory[0]->Subcategory[1]->name);

        $this->connection->clear();
    }

    public function testSelfReferencingWithDoubleNesting(): void
    {
        $before     = $this->conn->count();
        $categories = $this->query->from('Forum_Category.Subcategory.Subcategory')
            ->orderBy('Forum_Category.name, Forum_Category.Subcategory.name, Forum_Category.Subcategory.Subcategory.name')
            ->execute();

        $this->assertCount(7, $categories);
        $this->assertRootAndChildren($categories[0]);
        $this->assertSame($before + 1, $this->conn->count());
    }

    public function testSelfReferencingWithNestingAndConditions(): void
    {
        $before = $this->conn->count();
        $leaves = $this->query->from('Forum_Category.Parent.Parent')
            ->where('Forum_Category.name LIKE ?', 'Sub%Sub%')
            ->orderBy('Forum_Category.name')
            ->execute();

        $this->assertCount(4, $leaves);
        $expected = array(
            'Sub 1 Sub 1' => 'Sub 1',
            'Sub 1 Sub 2' => 'Sub 1',
            'Sub 2 Sub 1' => 'Sub 2',
            'Sub 2 Sub 2' => 'Sub 2',
        );
        foreach ($leaves as $i => $leaf) {
            $this->assertSame(array_keys($expected)[$i], $leaf->name);
            $this->assertSame($expected[$leaf->name], $leaf->Parent->name);
            $this->assertSame('Root', $leaf->Parent->Parent->name);
        }
        $this->assertSame($leaves[0]->Parent, $leaves[1]->Parent);
        $this->assertSame($leaves[0]->Parent->Parent, $leaves[3]->Parent->Parent);
        $this->assertSame($before + 1, $this->conn->count());
    }

    public function testSelfReferencingWithNestingAndMultipleConditions(): void
    {
        $before     = $this->conn->count();
        $categories = $this->query->from('Forum_Category.Parent, Forum_Category.Subcategory')
            ->where('Forum_Category.name = ? OR Forum_Category.name = ?', array('Sub 1', 'Sub 2'))
            ->orderBy('Forum_Category.name, Forum_Category.Subcategory.name')
            ->execute();

        $this->assertCount(2, $categories);
        foreach ($categories as $i => $category) {
            $this->assertSame('Sub ' . ($i + 1), $category->name);
            $this->assertSame('Root', $category->Parent->name);
            $this->assertChildren($category);
        }
        $this->assertSame($before + 1, $this->conn->count());
    }

    public function testSelfReferencingWithIsNull(): void
    {
        $before     = $this->conn->count();
        $categories = $this->query->from('Forum_Category.Subcategory.Subcategory')
            ->where('Forum_Category.parent_category_id IS NULL')
            ->orderBy('Forum_Category.Subcategory.name, Forum_Category.Subcategory.Subcategory.name')
            ->execute();

        $this->assertCount(1, $categories);
        $this->assertRootAndChildren($categories[0]);
        $this->assertSame($before + 1, $this->conn->count());
    }

    private function assertRootAndChildren(Forum_Category $root): void
    {
        $this->assertSame('Root', $root->name);
        $this->assertCount(2, $root->Subcategory);
        foreach ($root->Subcategory as $i => $child) {
            $this->assertSame('Sub ' . ($i + 1), $child->name);
            $this->assertChildren($child);
        }
    }

    private function assertChildren(Forum_Category $child): void
    {
        $this->assertCount(2, $child->Subcategory);
        $this->assertSame($child->name . ' Sub 1', $child->Subcategory[0]->name);
        $this->assertSame($child->name . ' Sub 2', $child->Subcategory[1]->name);
    }
}
