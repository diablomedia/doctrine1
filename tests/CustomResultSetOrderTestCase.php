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
 * Doctrine_CustomResultSetOrderTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('unsorted')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_CustomResultSetOrderTestCase extends Doctrine_UnitTestCase
{

    /**
     * Prepares the data under test.
     *
     * 1st category: 3 Boards
     * 2nd category: 1 Board
     * 3rd category: 0 boards
     *
     */
    public function prepareData(): void
    {
        $this->connection->clear();
        $cat1           = new CategoryWithPosition();
        $cat1->position = 0;
        $cat1->name     = 'First';

        $cat2           = new CategoryWithPosition();
        $cat2->position = 0; // same 'priority' as the first
        $cat2->name     = 'Second';

        $cat3           = new CategoryWithPosition();
        $cat3->position = 1;
        $cat3->name     = 'Third';

        $board1           = new BoardWithPosition();
        $board1->position = 0;

        $board2           = new BoardWithPosition();
        $board2->position = 1;

        $board3           = new BoardWithPosition();
        $board3->position = 2;

        // The first category gets 3 boards!
        $cat1->Boards[0] = $board1;
        $cat1->Boards[1] = $board2;
        $cat1->Boards[2] = $board3;

        $board4           = new BoardWithPosition();
        $board4->position = 0;

        // The second category gets 1 board!
        $cat2->Boards[0] = $board4;

        $this->connection->flush();
    }

    /**
     * Prepares the tables.
     */
    public function prepareTables(): void
    {
        $this->tables = array('CategoryWithPosition', 'BoardWithPosition');
        parent::prepareTables();
    }

    public function testQueryWithOrdering2(): void
    {
        $this->assertBoardOrder(Doctrine_Core::HYDRATE_ARRAY);
    }

    public function testQueryWithOrdering(): void
    {
        $this->assertBoardOrder(Doctrine_Core::HYDRATE_RECORD);
    }

    private function assertBoardOrder(int $hydration): void
    {
        // Break ties by category so the first category's rows straddle the second.
        $before     = $this->conn->count();
        $categories = $this->query->select('c.*, b.*')
            ->from('CategoryWithPosition c')
            ->leftJoin('c.Boards b')
            ->orderBy('c.position, b.position, c.name')
            ->execute(array(), $hydration);

        $actual = array();
        foreach ($categories as $category) {
            $positions = array();
            foreach ($category['Boards'] as $board) {
                $this->assertSame($category['id'], $board['category_id']);
                $positions[] = $board['position'];
            }
            $actual[] = array($category['name'], $positions);
        }

        $this->assertSame(array(array('First', array(0, 1, 2)), array('Second', array(0)), array('Third', array())), $actual);
        $this->assertSame($before + 1, $this->conn->count());
    }
}
