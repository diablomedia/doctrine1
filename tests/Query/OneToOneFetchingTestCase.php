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
 * Doctrine_Query_MultiJoin2_TestCase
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
class Doctrine_Query_OneToOneFetchingTestCase extends Doctrine_UnitTestCase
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
        $cat->name     = 'Testcat';
        $cat->position = 0;
        $cat->save();

        $board             = new QueryTest_Board();
        $board->name       = 'Testboard';
        $board->categoryId = $cat->id;
        $board->position   = 0;
        $board->save();

        $author           = new QueryTest_User();
        $author->username = 'romanbb';
        $author->save();

        $lastEntry           = new QueryTest_Entry();
        $lastEntry->authorId = $author->id;
        $lastEntry->date     = 1234;
        $lastEntry->save();

        // Set the last entry
        $board->lastEntry = $lastEntry;
        $board->save();

        $visibleRank        = new QueryTest_Rank();
        $visibleRank->title = 'Freak';
        $visibleRank->color = 'red';
        $visibleRank->icon  = 'freak.png';
        $visibleRank->save();

        // grant him a rank
        $author->visibleRank = $visibleRank;
        $author->save();
    }

    public function testInitializeData(): void
    {
        $this->assertCount(1, $this->conn->query('FROM QueryTest_Board'));
    }

    public function testOneToOneArrayFetchingWithExistingRelations(): void
    {
        $this->assertEntryAndAuthor(Doctrine_Core::HYDRATE_ARRAY, 'le.*');
    }

    public function testOneToOneRecordFetchingWithExistingRelations(): void
    {
        $this->assertEntryAndAuthor(Doctrine_Core::HYDRATE_RECORD, 'le.date');
    }

    private function assertEntryAndAuthor(int $hydration, string $entryFields): void
    {
        $before = $this->conn->count();
        $board  = $this->fetchBoard($hydration, $entryFields);
        $this->assertTrue(isset($board['lastEntry']));
        $this->assertSame(1234, $board['lastEntry']['date']);
        $author = $board['lastEntry']['author'];
        $this->assertSame('romanbb', $author['username']);
        $this->assertSame('Freak', $author['visibleRank']['title']);
        $this->assertSame('red', $author['visibleRank']['color']);
        $this->assertSame('freak.png', $author['visibleRank']['icon']);
        $this->assertSame($before + 1, $this->conn->count());
    }

    public function testOneToOneArrayFetchingWithEmptyRelations(): void
    {
        $board = $this->conn->query('FROM QueryTest_Board')->getFirst();
        self::assertInstanceOf(QueryTest_Board::class, $board);
        $board->lastEntryId = null;
        $board->save();
        $this->conn->clear();

        $this->assertFalse(isset($this->fetchBoard(Doctrine_Core::HYDRATE_ARRAY)['lastEntry']));
    }

    public function testOneToOneRecordFetchingWithEmptyRelations(): void
    {
        $board = $this->conn->query('FROM QueryTest_Board')->getFirst();
        self::assertInstanceOf(QueryTest_Board::class, $board);
        $board->lastEntryId = null;
        $board->lastEntry   = null;
        $board->save();
        $this->conn->clear();

        $this->assertFalse(isset($this->fetchBoard(Doctrine_Core::HYDRATE_RECORD)['lastEntry']));
    }

    private function fetchBoard(int $hydration, string $entryFields = 'le.*'): QueryTest_Board|array
    {
        $categories = $this->query->select("c.*, b.*, $entryFields, a.username, vr.title, vr.color, vr.icon")
            ->from('QueryTest_Category c')
            ->leftJoin('c.boards b')
            ->leftJoin('b.lastEntry le')
            ->leftJoin('le.author a')
            ->leftJoin('a.visibleRank vr')
            ->execute(array(), $hydration);

        $this->assertCount(1, $categories);
        $this->assertCount(1, $categories[0]['boards']);
        $board = $categories[0]['boards'][0];
        $this->assertSame('Testboard', $board['name']);

        return $board;
    }
}
