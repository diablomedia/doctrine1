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

use PHPUnit\Framework\Attributes\Group;

/**
 * Doctrine_Query_SubqueryTestCase
 * This test case is used for testing DQL subquery functionality
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[Group('query')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Query_SubqueryTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array(...self::USER_TABLES, 'Album');
        parent::prepareTables();
    }

    public function testSubqueryWithWherePartAndInExpression(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u')->where("u.id NOT IN (SELECT u2.id FROM User u2 WHERE u2.name = 'zYne')")->orderBy('u.id');

        $this->assertEquals(
            "SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.id NOT IN (SELECT e2.id AS e2__id FROM entity e2 WHERE (e2.name = 'zYne' AND (e2.type = 0))) AND (e.type = 0)) ORDER BY e.id",
            $q->getSqlQuery()
        );

        $users = $q->execute();

        $this->assertCount(7, $users);
        $this->assertEquals('Arnold Schwarzenegger', $users[0]->name);
    }

    public function testSubqueryAllowsSelectingOfAnyField(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u')->where('u.id NOT IN (SELECT g.user_id FROM Groupuser g)');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.id NOT IN (SELECT g.user_id AS g__user_id FROM groupuser g) AND (e.type = 0))', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing(array(4, 6, 7, 8, 9, 10, 11), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testSubqueryInSelectPart(): void
    {
        // ticket #307
        $q = new Doctrine_Query();

        $q->parseDqlQuery("SELECT u.name, (SELECT COUNT(p.id) FROM Phonenumber p WHERE p.entity_id = u.id) pcount FROM User u WHERE u.name = 'zYne' LIMIT 1");

        $this->assertEquals("SELECT e.id AS e__id, e.name AS e__name, (SELECT COUNT(p.id) AS p__0 FROM phonenumber p WHERE (p.entity_id = e.id)) AS e__0 FROM entity e WHERE (e.name = 'zYne' AND (e.type = 0)) LIMIT 1", $q->getSqlQuery());
        // test consequent call
        $this->assertEquals("SELECT e.id AS e__id, e.name AS e__name, (SELECT COUNT(p.id) AS p__0 FROM phonenumber p WHERE (p.entity_id = e.id)) AS e__0 FROM entity e WHERE (e.name = 'zYne' AND (e.type = 0)) LIMIT 1", $q->getSqlQuery());

        $users = $q->execute();

        $this->assertCount(1, $users);

        $this->assertEquals('zYne', $users[0]->name);
        $this->assertEquals(1, $users[0]->pcount);
    }

    public function testSubqueryInSelectPartWithRawSql(): void
    {
        // ticket DC-706
        $q = new Doctrine_Query();

        $q->parseDqlQuery("SELECT u.name, (SQL:SELECT COUNT(p.id) AS p__0 FROM phonenumber p WHERE (p.entity_id = e.id)) as pcount FROM User u WHERE u.name = 'zYne' LIMIT 1");

        $this->assertEquals("SELECT e.id AS e__id, e.name AS e__name, (SELECT COUNT(p.id) AS p__0 FROM phonenumber p WHERE (p.entity_id = e.id)) AS e__0 FROM entity e WHERE (e.name = 'zYne' AND (e.type = 0)) LIMIT 1", $q->getSqlQuery());
        // test consequent call
        $this->assertEquals("SELECT e.id AS e__id, e.name AS e__name, (SELECT COUNT(p.id) AS p__0 FROM phonenumber p WHERE (p.entity_id = e.id)) AS e__0 FROM entity e WHERE (e.name = 'zYne' AND (e.type = 0)) LIMIT 1", $q->getSqlQuery());

        $users = $q->execute();

        $this->assertCount(1, $users);

        $this->assertEquals('zYne', $users[0]->name);
        $this->assertEquals(1, $users[0]->pcount);
    }

    public function testSubqueryInSelectPart2(): void
    {
        // ticket #307
        $q = new Doctrine_Query();

        $q->parseDqlQuery("SELECT u.name, (SELECT COUNT(w.id) FROM User w WHERE w.id = u.id) pcount FROM User u WHERE u.name = 'zYne' LIMIT 1");

        $this->assertNotEquals("SELECT e.id AS e__id, e.name AS e__name, (SELECT COUNT(e.id) AS e__0 FROM entity e WHERE e.id = e.id AND (e.type = 0)) AS e__0 FROM entity e WHERE e.name = 'zYne' AND (e.type = 0) LIMIT 1", $q->getSqlQuery());
        $row = $q->fetchOne();
        self::assertInstanceOf(User::class, $row);
        $this->assertSame('zYne', $row->name);
        $this->assertEquals(1, $row->pcount);
    }

    public function testGetLimitSubqueryOrderBy2(): void
    {
        $q = new Doctrine_Query();
        $q->select('u.name, COUNT(DISTINCT a.id) num_albums');
        $q->from('User u, u.Album a');
        $q->orderBy('num_albums')->addOrderBy('u.id');
        $q->groupby('u.id');

        $q->limit(5);

        $users = $q->execute();

        $this->assertCount(5, $users);

        $page = $this->conn instanceof Doctrine_Connection_Mysql
            ? 'e.id IN (4, 5, 6, 7, 8)'
            : 'e.id IN (SELECT DISTINCT e2.id FROM entity e2 LEFT JOIN album a2 ON e2.id = a2.user_id WHERE (e2.type = 0) GROUP BY e2.id ORDER BY COUNT(DISTINCT a2.id), e2.id LIMIT 5)';
        $this->assertSame(
            'SELECT e.id AS e__id, e.name AS e__name, COUNT(DISTINCT a.id) AS a__0 FROM entity e LEFT JOIN album a ON e.id = a.user_id WHERE ' . $page . ' AND (e.type = 0) GROUP BY e.id ORDER BY a__0, e.id',
            $q->getSqlQuery()
        );
    }

    public function testLimitOrdersByDescendingAggregateBeforeApplyingThePageSize(): void
    {
        $albums = $this->conn->getTable('Album');
        foreach (array(4, 5, 5, 6, 6, 6) as $id) {
            $albums->create(array('name' => 'album', 'user_id' => $id))->save();
        }

        $rows = $this->query->select('u.id, COUNT(DISTINCT a.id) num_albums')
            ->from('User u')->leftJoin('u.Album a')
            ->groupBy('u.id')->having('num_albums > 0')
            ->orderBy('COUNT(DISTINCT a.id) DESC')->limit(2)->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array(6, 5), array_column($rows, 'id'));
        $this->assertEquals(array(3, 2), array_column($rows, 'num_albums'));
    }

    public function testAggregateFunctionsInOrderByAndHavingWithCount(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.*, COUNT(a.id) num_albums')
          ->from('User u')
          ->leftJoin('u.Album a')
          ->orderby('num_albums desc')
          ->groupby('u.id')
          ->having('num_albums > 0')
          ->limit(5);

        $this->assertEquals('SELECT COUNT(*) AS num_results FROM (SELECT e.id, COUNT(a.id) AS a__0 FROM entity e LEFT JOIN album a ON e.id = a.user_id WHERE (e.type = 0) GROUP BY e.id HAVING a__0 > 0) dctrn_count_query', $q->getCountSqlQuery());
        $this->assertSame(0, $q->count());
        $albums = $this->conn->getTable('Album');
        $albums->create(array('name' => 'first', 'user_id' => 4))->save();
        $albums->create(array('name' => 'second', 'user_id' => 4))->save();
        $albums->create(array('name' => 'third', 'user_id' => 5))->save();
        $this->assertSame(2, $q->count());
        $this->assertEquals(array(2, 1), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'num_albums'));
    }
}
