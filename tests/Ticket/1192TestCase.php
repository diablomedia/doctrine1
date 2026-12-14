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
 * Doctrine_Ticket_1192TestCase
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
class Doctrine_Ticket_1192TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Ticket_1192_CPK';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $test1          = new Ticket_1192_CPK();
        $test1->user_id = 1;
        $test1->name    = 'Test 1';
        $test1->save();

        $test2          = new Ticket_1192_CPK();
        $test2->user_id = 2;
        $test2->name    = 'Test 2';
        $test2->save();

        $test3          = new Ticket_1192_CPK();
        $test3->user_id = 2;
        $test3->name    = 'Test 3';
        $test3->save();
    }

    public static function groupedCounts(): iterable
    {
        yield 'no groups' => array(3, 0);
        yield 'one group with two rows' => array(2, 1);
        yield 'two groups' => array(1, 2);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    #[\PHPUnit\Framework\Attributes\DataProvider('groupedCounts')]
    public function testGroupedCountReturnsTheNumberOfGroups(int $minimumUserId, int $expected): void
    {
        $query = $this->query->select('t.user_id')->from('Ticket_1192_CPK t')
            ->setHydrationMode(Doctrine_Core::HYDRATE_NONE)
            ->where('t.user_id >= ?', $minimumUserId)
            ->groupBy('t.user_id');

        self::assertSame($expected, $query->count());
        self::assertCount($expected, $query->execute());
    }

    public function testGroupedCountWithHavingUsesTheOuterCount(): void
    {
        $query = $this->query->from('Ticket_1192_CPK t')
            ->groupBy('t.user_id')
            ->having('COUNT(t.id) > 0');

        self::assertSame(2, $query->count());
    }

    public function testSqliteHavingCountWithBoundIntegerMatchesLiteral(): void
    {
        $groups = $this->query->from('Ticket_1192_CPK t')
            ->groupBy('t.user_id')
            ->orderBy('t.user_id');
        $literal = (clone $groups)->having('COUNT(t.id) > 0');
        $bound   = (clone $groups)->having('COUNT(t.id) > ?', 0);

        $expectedIds = Doctrine_TestDatabase::resultColumn($literal->fetchArray(), 'user_id');
        self::assertSame(array(1, 2), $expectedIds);
        self::assertSame(
            array('count' => $literal->count(), 'user_ids' => $expectedIds),
            array('count' => $bound->count(), 'user_ids' => Doctrine_TestDatabase::resultColumn($bound->fetchArray(), 'user_id'))
        );
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testTest(): void
    {
        $q = Doctrine_Query::create()
                ->select('t.user_id')->setHydrationMode(Doctrine_Core::HYDRATE_NONE)
                ->from('Ticket_1192_CPK t')
                ->groupBy('t.user_id');

        $this->assertEquals('SELECT COUNT(*) AS num_results FROM ticket_1192__c_p_k t GROUP BY t.user_id', $q->getCountSqlQuery());
        $count = $q->count();
        $this->assertEquals(2, $count);
        $this->assertCount($count, $q->execute());
    }
}

/**
 * @property string|null $name
 * @property int|string|null $user_id
 */
class Ticket_1192_CPK extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array('primary' => true, 'autoincrement' => true));
        $this->hasColumn('user_id', 'integer', 4, array('primary' => true));
        $this->hasColumn('name', 'string', 255);
    }
}
