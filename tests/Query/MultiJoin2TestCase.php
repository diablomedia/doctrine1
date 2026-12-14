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
 * Doctrine_Query_MultiJoin2TestCase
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
class Doctrine_Query_MultiJoin2TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array(
            'QueryTest_Category', 'QueryTest_Board', 'QueryTest_Entry', 'QueryTest_User',
            'QueryTest_Rank', 'QueryTest_Subscription',
        );
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $cat           = new QueryTest_Category();
        $cat->name     = 'Cat1';
        $cat->position = 0;
        $cat->save();

        $board             = new QueryTest_Board();
        $board->name       = 'B1';
        $board->categoryId = $cat->id;
        $board->position   = 0;
        $board->save();

        $author           = new QueryTest_User();
        $author->username = 'romanb';
        $author->save();

        $lastEntry           = new QueryTest_Entry();
        $lastEntry->authorId = $author->id;
        $lastEntry->date     = 1234;
        $lastEntry->save();
        $board->lastEntry = $lastEntry;
        $board->save();

        $empty             = new QueryTest_Board();
        $empty->name       = 'B2';
        $empty->categoryId = $cat->id;
        $empty->position   = 1;
        $empty->save();
    }

    public function testInitializeData(): void
    {
        $this->assertCount(1, $this->conn->query('FROM QueryTest_Category'));
    }

    public function testMultipleJoinFetchingWithDeepJoins(): void
    {
        $this->assertDeepJoins(Doctrine_Core::HYDRATE_RECORD);
    }

    public function testMultipleJoinFetchingWithArrayFetching(): void
    {
        $this->assertDeepJoins(Doctrine_Core::HYDRATE_ARRAY);
    }

    private function assertDeepJoins(int $hydration): void
    {
        $before     = $this->conn->count();
        $categories = $this->query->select('c.*, subCats.*, b.*, le.*, a.*')
            ->from('QueryTest_Category c')
            ->leftJoin('c.subCategories subCats')
            ->leftJoin('c.boards b')
            ->leftJoin('b.lastEntry le')
            ->leftJoin('le.author a')
            ->where('c.parentCategoryId IS NULL')
            ->orderBy('c.position ASC, subCats.position ASC, b.position ASC')
            ->execute(array(), $hydration);

        $this->assertCount(1, $categories);
        $this->assertSame('Cat1', $categories[0]['name']);
        $this->assertCount(0, $categories[0]['subCategories']);
        $boards = $categories[0]['boards'];
        if ($hydration === Doctrine_Core::HYDRATE_ARRAY) {
            self::assertIsArray($boards);
        } else {
            self::assertInstanceOf(Doctrine_Collection::class, $boards);
        }
        $this->assertCount(2, $boards);
        $this->assertSame('B1', $boards[0]['name']);
        $this->assertSame('romanb', $boards[0]['lastEntry']['author']['username']);
        $this->assertSame('B2', $boards[1]['name']);
        $this->assertFalse(isset($boards[1]['lastEntry']));
        $this->assertSame($before + 1, $this->conn->count());
    }
}
