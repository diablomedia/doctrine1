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
 * Doctrine_Query_LimitTestCase
 *
 * This test case is used for testing DQL LIMIT clause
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
class Doctrine_Query_LimitTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Photo';
        $this->tables[] = 'Tag';
        $this->tables[] = 'Phototag';

        parent::prepareTables();
    }

    public function testLimitWithNormalManyToMany(): void
    {
        $coll                 = new Doctrine_Collection($this->connection->getTable('Photo'));
        $tag                  = new Tag();
        $tag->tag             = 'Some tag';
        $coll[0]->Tag[0]      = $tag;
        $coll[0]->name        = 'photo 1';
        $coll[1]->Tag[0]      = $tag;
        $coll[1]->name        = 'photo 2';
        $coll[2]->Tag[0]      = $tag;
        $coll[2]->name        = 'photo 3';
        $coll[3]->Tag[0]->tag = 'Other tag';
        $coll[3]->name        = 'photo 4';
        $this->connection->flush();

        $q = new Doctrine_Query();
        $q->from('Photo')->where('Photo.Tag.id = ?')->orderby('Photo.id DESC')->limit(100);

        $photos = $q->execute(array(1));
        $this->assertCount(3, $photos);
        $page = $this->conn instanceof Doctrine_Connection_Mysql
            ? 'p.id IN (3, 2, 1)'
            : 'p.id IN (SELECT DISTINCT p3.id FROM photo p3 LEFT JOIN phototag p4 ON (p3.id = p4.photo_id) LEFT JOIN tag t2 ON t2.id = p4.tag_id WHERE t2.id = ? ORDER BY p3.id DESC LIMIT 100)';
        $this->assertSame(
            'SELECT p.id AS p__id, p.name AS p__name FROM photo p LEFT JOIN phototag p2 ON (p.id = p2.photo_id) LEFT JOIN tag t ON t.id = p2.tag_id WHERE ' . $page . ' AND (t.id = ?) ORDER BY p.id DESC',
            $q->getSqlQuery(array(1))
        );
    }

    public function testLimitWithOneToOneLeftJoin(): void
    {
        $q = new Doctrine_Query();
        $q->select('u.id, e.*')->from('User u, u.Email e')->limit(5);

        $users = $q->execute();
        $this->assertCount(5, $users);
        $this->assertEquals('SELECT e.id AS e__id, e2.id AS e2__id, e2.address AS e2__address FROM entity e LEFT JOIN email e2 ON e.email_id = e2.id WHERE (e.type = 0) LIMIT 5', $q->getSqlQuery());
    }
    public function testLimitWithOneToOneInnerJoin(): void
    {
        $q = new Doctrine_Query();
        $q->select('u.id, e.*')->from('User u, u:Email e')->limit(5);

        $users = $q->execute();
        $this->assertCount(5, $users);
        $this->assertEquals('SELECT e.id AS e__id, e2.id AS e2__id, e2.address AS e2__address FROM entity e INNER JOIN email e2 ON e.email_id = e2.id WHERE (e.type = 0) LIMIT 5', $q->getSqlQuery());
    }

    public function testLimitWithOneToManyLeftJoin(): void
    {
        $q = new Doctrine_Query();
        $q->select('u.id, p.*')->from('User u, u.Phonenumber p')->orderBy('u.id ASC')->limit(5);

        $page = $this->conn instanceof Doctrine_Connection_Mysql
            ? 'e.id IN (4, 5, 6, 7, 8)'
            : 'e.id IN (SELECT DISTINCT e2.id FROM entity e2 LEFT JOIN phonenumber p2 ON e2.id = p2.entity_id WHERE (e2.type = 0) ORDER BY e2.id ASC LIMIT 5)';
        $this->assertSame(
            'SELECT e.id AS e__id, p.id AS p__id, p.phonenumber AS p__phonenumber, p.entity_id AS p__entity_id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE ' . $page . ' AND (e.type = 0) ORDER BY e.id ASC',
            $q->getSqlQuery()
        );

        $users = $q->execute();
        $count = $this->conn->count();
        $this->assertCount(5, $users);
        $users[0]->Phonenumber[0];
        $this->assertEquals($count, $this->conn->count());

        $q->offset(2);

        $users = $q->execute();
        $count = $this->conn->count();
        $this->assertCount(5, $users);
        $users[3]->Phonenumber[0];
        $this->assertEquals($count, $this->conn->count());
    }

    public function testLimitWithOneToManyLeftJoinAndCondition(): void
    {
        $q = new Doctrine_Query();
        $q->select('User.name')->from('User')->where("User.Phonenumber.phonenumber LIKE '%123%'")->orderBy('User.id ASC')->limit(5);

        $users = $q->execute();

        $this->assertCount(5, $users);

        $this->assertEquals('zYne', $users[0]->name);
        $this->assertEquals('Arnold Schwarzenegger', $users[1]->name);
        $this->assertEquals('Michael Caine', $users[2]->name);
        $this->assertEquals('Sylvester Stallone', $users[3]->name);
        $this->assertEquals('Jean Reno', $users[4]->name);

        $page = $this->conn instanceof Doctrine_Connection_Mysql
            ? 'e.id IN (4, 5, 6, 8, 10)'
            : "e.id IN (SELECT DISTINCT e2.id FROM entity e2 LEFT JOIN phonenumber p2 ON e2.id = p2.entity_id WHERE p2.phonenumber LIKE '%123%' AND (e2.type = 0) ORDER BY e2.id ASC LIMIT 5)";
        $this->assertSame(
            'SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE ' . $page . " AND (p.phonenumber LIKE '%123%' AND (e.type = 0)) ORDER BY e.id ASC",
            $q->getSqlQuery()
        );
    }


    public function testLimitWithOneToManyLeftJoinAndOrderBy(): void
    {
        $q = new Doctrine_Query();
        $q->select('u.name, e.address')->distinct()->from('User u')
            ->leftJoin('u.Email e')->leftJoin('u.Phonenumber p')
            ->where("p.phonenumber LIKE '%123%'")->orderBy('e.address')->limit(5);

        $users = $q->execute();

        $this->assertEquals('Arnold Schwarzenegger', $users[0]->name);
        $this->assertEquals('Michael Caine', $users[1]->name);
        $this->assertEquals('Jean Reno', $users[2]->name);
        $this->assertEquals('Sylvester Stallone', $users[3]->name);
        $this->assertEquals('zYne', $users[4]->name);

        $this->assertCount(5, $users);
    }

    public function testLimitWithOneToManyInnerJoin(): void
    {
        $q = new Doctrine_Query();
        $q->select('u.id, p.*')->from('User u INNER JOIN u.Phonenumber p');
        $q->orderBy('u.id ASC')->limit(5);

        $users = $q->execute();
        $count = $this->conn->count();
        $this->assertCount(5, $users);
        $users[0]->Phonenumber[0];
        $this->assertEquals($count, $this->conn->count());


        $q->offset(2);

        $users = $q->execute();
        $count = $this->conn->count();
        $this->assertCount(5, $users);
        $users[3]->Phonenumber[0];
        $this->assertEquals($count, $this->conn->count());

        $page = $this->conn instanceof Doctrine_Connection_Mysql
            ? 'e.id IN (6, 7, 8, 9, 10)'
            : 'e.id IN (SELECT DISTINCT e2.id FROM entity e2 INNER JOIN phonenumber p2 ON e2.id = p2.entity_id WHERE (e2.type = 0) ORDER BY e2.id ASC LIMIT 5 OFFSET 2)';
        $this->assertSame(
            'SELECT e.id AS e__id, p.id AS p__id, p.phonenumber AS p__phonenumber, p.entity_id AS p__entity_id FROM entity e INNER JOIN phonenumber p ON e.id = p.entity_id WHERE ' . $page . ' AND (e.type = 0) ORDER BY e.id ASC',
            $q->getSqlQuery()
        );
    }

    public function testLimitWithPreparedQueries(): void
    {
        $q = new Doctrine_Query();
        $q->select('u.id, p.id')->from('User u LEFT JOIN u.Phonenumber p');
        $q->where('u.name = ?', array('zYne'));
        $q->orderBy('u.id ASC')->limit(5);
        $users = $q->execute();

        $this->assertCount(1, $users);
        $count = $this->conn->count();
        $users[0]->Phonenumber[0];
        $this->assertEquals($count, $this->conn->count());

        $page = $this->conn instanceof Doctrine_Connection_Mysql
            ? 'e.id IN (4)'
            : 'e.id IN (SELECT DISTINCT e2.id FROM entity e2 LEFT JOIN phonenumber p2 ON e2.id = p2.entity_id WHERE e2.name = ? AND (e2.type = 0) ORDER BY e2.id ASC LIMIT 5)';
        $this->assertSame(
            'SELECT e.id AS e__id, p.id AS p__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE ' . $page . ' AND (e.name = ? AND (e.type = 0)) ORDER BY e.id ASC',
            $q->getSqlQuery()
        );

        $q = new Doctrine_Query();
        $q->select('u.id, p.id')->from('User u LEFT JOIN u.Phonenumber p');
        $q->where('u.name LIKE ? OR u.name LIKE ?');
        $q->orderBy('u.id ASC')->limit(5);

        $params = array('%zYne%', '%Arnold%');
        $users  = $q->execute($params);
        $this->assertCount(2, $users);


        $count = $this->conn->count();
        $users[0]->Phonenumber[0];
        $this->assertEquals($count, $this->conn->count());

        $page = $this->conn instanceof Doctrine_Connection_Mysql
            ? 'e.id IN (4, 5)'
            : 'e.id IN (SELECT DISTINCT e2.id FROM entity e2 LEFT JOIN phonenumber p2 ON e2.id = p2.entity_id WHERE (e2.name LIKE ? OR e2.name LIKE ?) AND (e2.type = 0) ORDER BY e2.id ASC LIMIT 5)';
        $this->assertSame(
            'SELECT e.id AS e__id, p.id AS p__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE ' . $page . ' AND (e.name LIKE ? OR e.name LIKE ?) AND (e.type = 0) ORDER BY e.id ASC',
            $q->getSqlQuery($params)
        );
    }

    public function testConnectionFlushing(): void
    {
        $q = new Doctrine_Query();
        $q->from('User.Phonenumber');
        $q->where('User.name = ?', array('zYne'));
        $q->limit(5);

        $users = $q->execute();

        $page = $this->conn instanceof Doctrine_Connection_Mysql
            ? 'e.id IN (4)'
            : 'e.id IN (SELECT DISTINCT e2.id FROM entity e2 LEFT JOIN phonenumber p2 ON e2.id = p2.entity_id WHERE e2.name = ? AND (e2.type = 0) LIMIT 5)';
        $this->assertSame(
            'SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id, p.id AS p__id, p.phonenumber AS p__phonenumber, p.entity_id AS p__entity_id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE ' . $page . ' AND (e.name = ? AND (e.type = 0))',
            $q->getSqlQuery()
        );

        $this->assertCount(1, $users);
        //$this->connection->flush();
    }
    public function testLimitWithManyToManyColumnAggInheritanceLeftJoin(): void
    {
        $q = new Doctrine_Query();
        $q->from('User.Group')->limit(5);

        $users = $q->execute();

        $this->assertCount(5, $users);

        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);

        $user->Group[1]->name = 'Tough guys inc.';

        $user->Group[2]->name = 'Terminators';

        $user2 = $this->objTable->find(4);
        self::assertInstanceOf(User::class, $user2);
        //$user2->Group = $user->Group;
        $user2->Group   = new Doctrine_Collection('Group');
        $user2->Group[] = $user->Group[0];
        $user2->Group[] = $user->Group[1];
        $user2->Group[] = $user->Group[2];

        $user3 = $this->objTable->find(6);
        self::assertInstanceOf(User::class, $user3);
        //$user3->Group = $user->Group;
        $user3->Group   = new Doctrine_Collection('Group');
        $user3->Group[] = $user->Group[0];
        $user3->Group[] = $user->Group[1];
        $user3->Group[] = $user->Group[2];

        $this->assertEquals('Action Actors', $user->Group[0]->name);
        $this->assertCount(3, $user->Group);
        $this->assertCount(3, $user2->Group);
        $this->assertCount(3, $user3->Group);

        $this->connection->flush();

        $this->assertEquals('Action Actors', $user->Group[0]->name);
        $this->assertCount(3, $user->Group);

        $q = new Doctrine_Query();
        $q->from('User')->where('User.Group.id = ?')->orderby('User.id ASC')->limit(5);

        $users = $q->execute(array($user->Group[1]->id));

        $this->assertCount(3, $users);

        $this->connection->clear();
        $q = new Doctrine_Query();
        $q->from('User')->where('User.Group.id = ?')->orderby('User.id DESC');
        $users = $q->execute(array($user->Group[1]->id));

        $this->assertCount(3, $users);
    }

    public function testLimitAttribute(): void
    {
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);

        $user->Group[1]->name = 'Tough guys inc.';

        $user->Group[2]->name = 'Terminators';

        $user2 = $this->objTable->find(4);
        self::assertInstanceOf(User::class, $user2);
        //$user2->Group = $user->Group;
        $user2->Group   = new Doctrine_Collection('Group');
        $user2->Group[] = $user->Group[0];
        $user2->Group[] = $user->Group[1];
        $user2->Group[] = $user->Group[2];

        $user3 = $this->objTable->find(6);
        self::assertInstanceOf(User::class, $user3);
        //$user3->Group = $user->Group;
        $user3->Group   = new Doctrine_Collection('Group');
        $user3->Group[] = $user->Group[0];
        $user3->Group[] = $user->Group[1];
        $user3->Group[] = $user->Group[2];
        $this->connection->flush();
        $this->manager->setAttribute(Doctrine_Core::ATTR_QUERY_LIMIT, Doctrine_Core::LIMIT_ROWS);

        $this->connection->clear();
        $q = new Doctrine_Query();
        $q->from('User')->where('User.Group.name = ?')->orderby('User.id DESC')->limit(5);
        $users = $q->execute(array('Tough guys inc.'));

        $this->assertCount(3, $users);

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e LEFT JOIN groupuser g ON (e.id = g.user_id) LEFT JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 WHERE (e2.name = ? AND (e.type = 0)) ORDER BY e.id DESC LIMIT 5', $q->getSqlQuery());
        $this->manager->setAttribute(Doctrine_Core::ATTR_QUERY_LIMIT, Doctrine_Core::LIMIT_RECORDS);
    }

    public function testLimitWithManyToManyAndColumnAggregationInheritance(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u, u.Group g')->where('g.id > 1')->orderby('u.name DESC')->limit(10);
        $this->assertNotEmpty($q->execute());
    }

    public function testLimitNoticesOrderbyJoins(): void
    {
        $q = new Doctrine_Query();

        $q->from('Photo p')
          ->leftJoin('p.Tag t')
          ->orderby('t.id DESC')->limit(10);

        $page = $this->conn instanceof Doctrine_Connection_Mysql
            ? 'p.id IS NULL'
            : 'p.id IN (SELECT DISTINCT p3.id FROM photo p3 LEFT JOIN phototag p4 ON (p3.id = p4.photo_id) LEFT JOIN tag t2 ON t2.id = p4.tag_id ORDER BY t2.id DESC LIMIT 10)';
        $this->assertSame(
            'SELECT p.id AS p__id, p.name AS p__name, t.id AS t__id, t.tag AS t__tag FROM photo p LEFT JOIN phototag p2 ON (p.id = p2.photo_id) LEFT JOIN tag t ON t.id = p2.tag_id WHERE ' . $page . ' ORDER BY t.id DESC',
            $q->getSqlQuery()
        );
    }

    public function testLimitSubqueryNotNeededIfSelectSingleFieldDistinct(): void
    {
        $q = new Doctrine_Query();
        $q->select('u.id')->distinct()->from('User u LEFT JOIN u.Phonenumber p');
        $q->where('u.name = ?');
        $q->limit(5);

        $users = $q->execute(array('zYne'));
        $this->assertCount(1, $users);

        $this->assertEquals('SELECT DISTINCT e.id AS e__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.name = ? AND (e.type = 0)) LIMIT 5', $q->getSqlQuery());
    }
}
