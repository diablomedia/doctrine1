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
 * Doctrine_QueryTestCase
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
class Doctrine_QueryTestCase extends Doctrine_UnitTestCase
{
    public function testDqlUpdateWithRecordCallbacks(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_DQL_CALLBACKS, true);
        $this->objTable->setRecordListener(new Doctrine_Record_Listener());
        $count = Doctrine_Query::create()->update('User u')->set('u.name', '?', 'Updated')
            ->where('u.name = ?', 'zYne')->execute();
        $this->assertEquals(1, $count);
    }

    public function testCachedAggregatesUseTheBoundConnection(): void
    {
        $this->manager->bindComponent('User', 'main');
        $cache = new Doctrine_Cache_Array();
        for ($i = 0; $i < 2; ++$i) {
            $query = Doctrine_Query::create()
                ->select('COUNT(u.id) AS total')
                ->from('User u')
                ->useQueryCache($cache);
            $this->assertEquals(8, $query->fetchOne()->total);
            $this->assertSame($this->conn, $query->getConnection());
        }
    }

    public function testWhereInSupportInDql(): void
    {
        $q = Doctrine_Query::create()
            ->from('User u')
            ->where('u.id IN ?', array(array(1, 2, 3)))
            ->whereNotIn('u.name', array('', 'a'))
            ->addWhere('u.id NOT IN ?', array(array(4, 5, 6, 7)));

        $this->assertEquals(
            'SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.id IN (?, ?, ?) AND e.name NOT IN (?, ?) AND e.id NOT IN (?, ?, ?, ?) AND (e.type = 0))',
            $q->getSqlQuery()
        );
    }


    public function testWhereInSupportInDql2(): void
    {
        $q = Doctrine_Query::create()
            ->from('User u')
            ->where('u.id IN ?', array(1));

        $this->assertEquals(
            'SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.id IN (?) AND (e.type = 0))',
            $q->getSqlQuery()
        );
    }


    public function testGetQueryHookResetsTheManuallyAddedDqlParts(): void
    {
        $q = new MyQuery();

        $q->from('User u');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.id = 4 AND (e.type = 0))', $q->getSqlQuery());

        // test consequent calls
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.id = 4 AND (e.type = 0))', $q->getSqlQuery());
    }


    public function testParseClauseSupportsArithmeticOperators(): void
    {
        $q = new Doctrine_Query();

        $str = $q->parseClause('2 + 3');

        $this->assertEquals('2 + 3', $str);

        $str = $q->parseClause('2 + 3 - 5 * 6');

        $this->assertEquals('2 + 3 - 5 * 6', $str);
    }
    public function testParseClauseSupportsArithmeticOperatorsWithFunctions(): void
    {
        $q = new Doctrine_Query();

        $str = $q->parseClause('ACOS(2) + 3');

        $this->assertEquals('ACOS(2) + 3', $str);
    }

    public function testParseClauseSupportsArithmeticOperatorsWithParenthesis(): void
    {
        $q = new Doctrine_Query();

        $str = $q->parseClause('(3 + 3)*3');

        $this->assertEquals('(3 + 3)*3', $str);

        $str = $q->parseClause('((3 + 3)*3 - 123) * 12 * (13 + 31)');

        $this->assertEquals('((3 + 3)*3 - 123) * 12 * (13 + 31)', $str);
    }

    public function testParseClauseSupportsArithmeticOperatorsWithParenthesisAndFunctions(): void
    {
        $q = new Doctrine_Query();

        $str = $q->parseClause('(3 + 3)*ACOS(3)');

        $this->assertEquals('(3 + 3)*ACOS(3)', $str);

        $str = $q->parseClause('((3 + 3)*3 - 123) * ACOS(12) * (13 + 31)');

        $this->assertEquals('((3 + 3)*3 - 123) * ACOS(12) * (13 + 31)', $str);
    }

    public function testParseClauseSupportsComponentReferences(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u')->leftJoin('u.Phonenumber p');
        $q->getSqlQuery();
        //Doctrine_Core::dump($q->getCachedForm(array('foo' => 'bar')));
        $this->assertEquals("CONCAT('u.name', e.name)", $q->parseClause("CONCAT('u.name', u.name)"));
    }

    public function testCountMaintainsParams(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u');
        $q->leftJoin('u.Phonenumber p');
        $q->where('u.name = ?', 'zYne');

        $this->assertEquals($q->count(), $q->execute()->count());
    }

    public function testCountWithGroupBy(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u');
        $q->leftJoin('u.Phonenumber p');
        $q->groupBy('p.entity_id');

        $this->assertEquals($q->count(), $q->execute()->count());
    }

    // ticket #821
    public function testQueryCopyClone(): void
    {
        $query = new Doctrine_Query();
        $query->select('u.*')->from('User u');
        $sql = $query->getSqlQuery();

        $data   = $query->execute();
        $query2 = $query->copy();

        $this->assertSame($sql, $query2->getSqlQuery());

        $query2->limit(0);
        $query2->offset(0);
        $query2->select('COUNT(u.id) as nb');

        $this->assertSame('SELECT COUNT(e.id) AS e__0 FROM entity e WHERE (e.type = 0)', $query2->getSqlQuery());
    }

    public function testNullAggregateIsSet(): void
    {
        $user                              = new User();
        $user->name                        = 'jon';
        $user->loginname                   = 'jwage';
        $user->Phonenumber[0]->phonenumber = new Doctrine_Expression('NULL');
        $user->save();
        $id = $user->id;
        $user->free();

        $query = Doctrine_Query::create()
                    ->select('u.*, p.*, SUM(p.phonenumber) summ')
                    ->from('User u')
                    ->leftJoin('u.Phonenumber p')
                    ->where('u.id = ?', $id);

        $users = $query->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertTrue(array_key_exists('summ', $users[0]));
    }

    public function testQueryWithNoSelectFromRootTableThrowsException(): void
    {
        $this->expectException(Doctrine_Query_Exception::class);
        $users = Doctrine_Query::create()
                    ->select('p.*')
                    ->from('User u')
                    ->leftJoin('u.Phonenumber p')
                    ->execute();
    }


    public function testOrQuerySupport(): void
    {
        $q1 = Doctrine_Query::create()
            ->select('u.id')
            ->from('User u')
            ->leftJoin('u.Phonenumber p')
            ->where('u.name = ?')
            ->orWhere('u.loginname = ?');

        $q2 = Doctrine_Query::create()
            ->select('u.id')
            ->from('User u')
            ->leftJoin('u.Phonenumber p')
            ->where('u.name = ? OR u.loginname = ?');

        $this->assertEquals(
            'SELECT e.id AS e__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id ' .
            'WHERE (e.name = ? OR e.loginname = ? AND (e.type = 0))',
            $q1->getSqlQuery()
        );

        $items1 = $q1->execute(array('zYne', 'jwage'), Doctrine_Core::HYDRATE_ARRAY);
        $items2 = $q2->execute(array('zYne', 'jwage'), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertEquals(count($items1), count($items2));

        $q1->free();
        $q2->free();
    }


    public function testOrQuerySupport2(): void
    {
        $q1 = Doctrine_Query::create()
            ->select('u.id')
            ->from('User u')
            ->leftJoin('u.Phonenumber p')
            ->where('u.name = ?')
            ->andWhere('u.loginname = ?')
            ->orWhere('u.id = ?');

        $q2 = Doctrine_Query::create()
            ->select('u.id')
            ->from('User u')
            ->leftJoin('u.Phonenumber p')
            ->where('(u.name = ? AND u.loginname = ?) OR (u.id = ?)');

        $this->assertEquals(
            'SELECT e.id AS e__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id ' .
            'WHERE (e.name = ? AND e.loginname = ? OR e.id = ? AND (e.type = 0))',
            $q1->getSqlQuery()
        );

        $items1 = $q1->execute(array('jon', 'jwage', 4), Doctrine_Core::HYDRATE_ARRAY);
        $items2 = $q2->execute(array('jon', 'jwage', 4), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertEquals(count($items1), count($items2));

        $q1->free();
        $q2->free();
    }


    public function testOrQuerySupport3(): void
    {
        $q1 = Doctrine_Query::create()
            ->select('u.id')
            ->from('User u')
            ->leftJoin('u.Phonenumber p')
            ->where("u.name = 'jon'")
            ->andWhere("u.loginname = 'jwage'")
            ->orWhere('u.id = 4')
            ->orWhere('u.id = 5')
            ->andWhere("u.name LIKE 'Arnold%'");

        $q2 = Doctrine_Query::create()
            ->select('u.id')
            ->from('User u')
            ->leftJoin('u.Phonenumber p')
            ->where("((u.name = 'jon' AND u.loginname = 'jwage') OR (u.id = 4 OR (u.id = 5 AND u.name LIKE 'Arnold%')))");

        $this->assertEquals(
            'SELECT e.id AS e__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id ' .
            "WHERE (e.name = 'jon' AND e.loginname = 'jwage' OR e.id = 4 OR e.id = 5 AND e.name LIKE 'Arnold%' AND (e.type = 0))",
            $q1->getSqlQuery()
        );

        $items1 = $q1->execute(array(), Doctrine_Core::HYDRATE_ARRAY);
        $items2 = $q2->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertEquals(count($items1), count($items2));

        $q1->free();
        $q2->free();
    }

    public function testParseTableAliasesWithBetweenInWhereClause(): void
    {
        $q1 = Doctrine_Query::create()
            ->select('u.id')
            ->from('QueryTest_User u')
            ->where('CURRENT_DATE() BETWEEN u.QueryTest_Subscription.begin AND u.QueryTest_Subscription.begin')
            ->addWhere('u.id != 5')
            ;

        $expected = 'SELECT q.id AS q__id FROM query_test__user q LEFT JOIN query_test__subscription q2 ON q.subscriptionid = q2.id WHERE (CURRENT_DATE() BETWEEN q2.begin AND q2.begin AND q.id != 5)';

        $this->assertEquals($expected, $q1->getSqlQuery());
    }


    public function testQuoteAndBracketUsageAsValueInQuery(): void
    {
        $q = Doctrine_Query::create()
            ->select('u.id')
            ->from('User u')
            ->where("u.name = 'John O\'Connor (West)'");

        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE (e.name = 'John O\'Connor (West)' AND (e.type = 0))", $q->getSqlQuery());
    }

    public function testAsAndBracketUsageAsValueInQuery(): void
    {
        $q = Doctrine_Query::create()
            ->select('u.id')
            ->from('User u')
            ->where("u.name = 'Total Kjeldahl Nitrogen (TKN) as N'");

        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE (e.name = 'Total Kjeldahl Nitrogen (TKN) as N' AND (e.type = 0))", $q->getSqlQuery());
    }

    public function testSetQueryClassManagerAttribute(): void
    {
        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_QUERY_CLASS, 'MyQuery');

        $q = Doctrine_Query::create();
        $this->assertInstanceOf(MyQuery::class, $q);

        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_QUERY_CLASS, 'Doctrine_Query');
    }

    public function testSetQueryClassConnectionAttribute(): void
    {
        $userTable = Doctrine_Core::getTable('User');
        $userTable->getConnection()->setAttribute(Doctrine_Core::ATTR_QUERY_CLASS, 'MyQuery');

        $q = $userTable->createQuery();
        $this->assertInstanceOf(MyQuery::class, $q);

        $userTable->getConnection()->setAttribute(Doctrine_Core::ATTR_QUERY_CLASS, 'Doctrine_Query');
    }

    public function testSetQueryClassTableAttribute(): void
    {
        $userTable = Doctrine_Core::getTable('User');
        $userTable->setAttribute(Doctrine_Core::ATTR_QUERY_CLASS, 'MyQuery');

        $q = $userTable->createQuery();
        $this->assertInstanceOf(MyQuery::class, $q);

        $userTable->setAttribute(Doctrine_Core::ATTR_QUERY_CLASS, 'Doctrine_Query');
    }

    public function testNoLimitSubqueryIfXToOneSelected(): void
    {
        $q = Doctrine_Query::create()
                    ->select('u.name, e.address')
                    ->from('User u')
                    ->leftJoin('u.Email e')
                    ->leftJoin('u.Phonenumber p')
                    ->distinct()
                    ->limit(1);

        $this->assertEquals('SELECT DISTINCT e.id AS e__id, e.name AS e__name, e2.id AS e2__id, e2.address AS e2__address FROM entity e LEFT JOIN email e2 ON e.email_id = e2.id LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) LIMIT 1', $q->getSqlQuery());
    }
}

class MyQuery extends Doctrine_Query
{
    public function preQuery()
    {
        $this->where('u.id = 4');
    }
}
