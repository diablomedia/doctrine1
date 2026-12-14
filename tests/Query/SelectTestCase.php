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
 * Doctrine_Query_SelectTestCase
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
class Doctrine_Query_SelectTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testUnknownAggregateAliasIsAbsentInPortableMode(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_EXPR);
        $this->assertFalse($this->query->hasSqlAggregateAlias('unknown'));
    }

    #[Group('database')]
    public function testPortableHydrationHandlesNullColumns(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_RTRIM);
        $rows = Doctrine_Query::create()->select('u.name, u.loginname')->from('User u')->orderBy('u.id')->fetchArray();
        $this->assertSame('zYne', $rows[0]['name']);
        $this->assertNull($rows[0]['loginname']);
    }

    #[Group('database')]
    public function testParseSelect(): void
    {
        $q = new Doctrine_Query();

        $q->select('TRIM(u.name) name')->from('User u')->orderBy('u.id');

        $this->assertSame('zYne', $q->execute()[0]->name);
    }

    #[Group('database')]
    public function testAggregateFunctionParsingSupportsMultipleComponentReferences(): void
    {
        $q = new Doctrine_Query();
        $q->select("CONCAT(u.name, ' ', e.address) value")
          ->from('User u')->innerJoin('u.Email e')->orderBy('u.id');

        $this->assertEquals("SELECT CONCAT(e.name, ' ', e2.address) AS e__0 FROM entity e INNER JOIN email e2 ON e.email_id = e2.id WHERE (e.type = 0) ORDER BY e.id", $q->getSqlQuery());

        $users = $q->execute();
        $this->assertEquals('zYne zYne@example.com', $users[0]->value);
    }

    #[Group('database')]
    public function testSelectDistinctIsSupported(): void
    {
        $q = new Doctrine_Query();

        $q->distinct()->select('u.name')->from('User u');

        $this->assertEquals('SELECT DISTINCT e.id AS e__id, e.name AS e__name FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertCount(8, $q->fetchArray());
    }

    #[Group('database')]
    public function testSelectDistinctIsSupported2(): void
    {
        $q = new Doctrine_Query();

        $q->select('DISTINCT u.name')->from('User u');

        $this->assertEquals('SELECT DISTINCT e.id AS e__id, e.name AS e__name FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertCount(8, $q->fetchArray());
    }

    #[Group('database')]
    public function testAggregateFunctionWithDistinctKeyword(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT COUNT(DISTINCT u.name) FROM User u');

        $this->assertEquals('SELECT COUNT(DISTINCT e.name) AS e__0 FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->conn->getTable('User')->create(['name' => 'zYne'])->save();
        $this->assertEquals(8, $q->execute([], Doctrine_Core::HYDRATE_SINGLE_SCALAR));
    }

    #[Group('database')]
    public function testAggregateFunction(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT COUNT(u.id) FROM User u');

        $this->assertEquals('SELECT COUNT(e.id) AS e__0 FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertEquals(8, $q->execute([], Doctrine_Core::HYDRATE_SINGLE_SCALAR));
    }

    #[Group('database')]
    public function testSelectPartSupportsMultipleAggregateFunctions(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT MAX(u.id), MIN(u.name) FROM User u');

        $this->assertEquals('SELECT MAX(e.id) AS e__0, MIN(e.name) AS e__1 FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertEquals([[11, 'Arnold Schwarzenegger']], $q->execute([], Doctrine_Core::HYDRATE_NONE));
    }

    #[Group('database')]
    public function testMultipleAggregateFunctionsWithMultipleComponents(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT MAX(u.id), MIN(u.name), COUNT(p.id) FROM User u, u.Phonenumber p');

        $this->assertEquals('SELECT MAX(e.id) AS e__0, MIN(e.name) AS e__1, COUNT(p.id) AS p__2 FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertEquals([[11, 'Arnold Schwarzenegger', 14]], $q->execute([], Doctrine_Core::HYDRATE_NONE));
    }

    public function testChangeUpdateToSelect(): void
    {
        $q = Doctrine_Query::create()
            ->update('User u')
            ->set('u.password', '?', 'newpassword')
            ->where('u.username = ?', 'jwage');

        $this->assertEquals(Doctrine_Query_Abstract::UPDATE, $q->getType());
        $this->assertEquals('UPDATE User u SET u.password = ? WHERE u.username = ?', $q->getDql());

        $q->select();

        $this->assertEquals(Doctrine_Query_Abstract::SELECT, $q->getType());
        $this->assertEquals(' FROM User u WHERE u.username = ?', $q->getDql());
    }

    public function testUnknownAggregateFunction(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_ALL);
        $q = new Doctrine_Query();

        $this->expectException(Doctrine_Query_Exception::class);
        $q->parseDqlQuery('SELECT UNKNOWN(u.id) FROM User u');

        $q->getSqlQuery();
    }

    #[Group('database')]
    public function testAggregateFunctionValueHydration(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.id, u.name, COUNT(p.id) FROM User u LEFT JOIN u.Phonenumber p GROUP BY u.id ORDER BY u.id');

        $users = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertEquals(1, $users[0]['COUNT']);

        $this->assertEquals(3, $users[1]['COUNT']);
        $this->assertEquals(1, $users[2]['COUNT']);
        $this->assertEquals(1, $users[3]['COUNT']);
        $this->assertEquals(3, $users[4]['COUNT']);
    }

    #[Group('database')]
    public function testSingleComponentWithAsterisk(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.* FROM User u');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->fetchArray();
        $this->assertCount(8, $rows);
        $this->assertSame([0], array_values(array_unique(array_column($rows, 'type'))));
    }

    #[Group('database')]
    public function testSingleComponentWithMultipleColumns(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.name, u.type FROM User u');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.type AS e__type FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->fetchArray();
        $this->assertCount(8, $rows);
        $this->assertSame([0], array_values(array_unique(array_column($rows, 'type'))));
    }

    #[Group('database')]
    public function testMultipleComponentsWithAsterisk(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.*, p.* FROM User u, u.Phonenumber p');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id, p.id AS p__id, p.phonenumber AS p__phonenumber, p.entity_id AS p__entity_id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->fetchArray();
        $this->assertCount(8, $rows);
        $this->assertSame(14, array_sum(array_map('count', array_column($rows, 'Phonenumber'))));
    }

    #[Group('database')]
    public function testMultipleComponentsWithMultipleColumns(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.id, u.name, p.id FROM User u, u.Phonenumber p');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, p.id AS p__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->fetchArray();
        $this->assertCount(8, $rows);
        $this->assertSame(14, array_sum(array_map('count', array_column($rows, 'Phonenumber'))));
    }

    #[Group('database')]
    public function testAggregateFunctionValueHydrationWithAliases(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.id, COUNT(p.id) count FROM User u, u.Phonenumber p GROUP BY u.id ORDER BY u.id');

        $users = $q->execute();

        $this->assertEquals(1, $users[0]->count);
        $this->assertEquals(3, $users[1]->count);
        $this->assertEquals(1, $users[2]->count);
        $this->assertEquals(1, $users[3]->count);
        $this->assertEquals(3, $users[4]->count);
    }

    #[Group('database')]
    public function testMultipleAggregateFunctionValueHydrationWithAliases(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.id, COUNT(p.id) count, MAX(p.phonenumber) max FROM User u, u.Phonenumber p GROUP BY u.id ORDER BY u.id');

        $users = $q->execute();
        $this->assertEquals(1, $users[0]->count);
        $this->assertEquals(3, $users[1]->count);
        $this->assertEquals(1, $users[2]->count);
        $this->assertEquals(1, $users[3]->count);
        $this->assertEquals(3, $users[4]->count);

        $this->assertEquals('123 123', $users[0]->max);
        $this->assertEquals('789 789', $users[1]->max);
        $this->assertEquals('123 123', $users[2]->max);
        $this->assertEquals('111 222 333', $users[3]->max);
        $this->assertEquals('444 555', $users[4]->max);
    }

    #[Group('database')]
    public function testMultipleAggregateFunctionValueHydrationWithAliasesAndCleanRecords(): void
    {
        $this->connection->clear();

        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.id, COUNT(p.id) count, MAX(p.phonenumber) max FROM User u, u.Phonenumber p GROUP BY u.id ORDER BY u.id');

        $this->assertEquals('SELECT e.id AS e__id, COUNT(p.id) AS p__0, MAX(p.phonenumber) AS p__1 FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) GROUP BY e.id ORDER BY e.id', $q->getSqlQuery());

        $users = $q->execute();

        $this->assertEquals(1, $users[0]->count);
        $this->assertEquals(3, $users[1]->count);
        $this->assertEquals(1, $users[2]->count);
        $this->assertEquals(1, $users[3]->count);
        $this->assertEquals(3, $users[4]->count);

        $this->assertEquals('123 123', $users[0]->max);
        $this->assertEquals('789 789', $users[1]->max);
        $this->assertEquals('123 123', $users[2]->max);
        $this->assertEquals('111 222 333', $users[3]->max);
        $this->assertEquals('444 555', $users[4]->max);
    }

    #[Group('database')]
    public function testWhereInSupportInDql(): void
    {
        $q = Doctrine_Query::create()
            ->select('u.id, p.id')
            ->from('User u')
            ->leftJoin('u.Phonenumber p')
            ->where('u.id IN ?');

        $params = array(array(4, 5, 6));

        $this->assertEquals(
            'SELECT e.id AS e__id, p.id AS p__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.id IN (?, ?, ?) AND (e.type = 0))',
            $q->getSqlQuery($params)
        );

        $users = $q->execute($params, Doctrine_Core::HYDRATE_ARRAY);

        $this->assertCount(3, $users);
        $this->assertEqualsCanonicalizing([4, 5, 6], array_column($users, 'id'));
        $this->assertSame([7], array_column($q->fetchArray([[7]]), 'id'));
    }
}
