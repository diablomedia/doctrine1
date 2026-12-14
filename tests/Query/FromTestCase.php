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
 * Doctrine_Query_FromTestCase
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
class Doctrine_Query_FromTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testCount(): void
    {
        $count = Doctrine_Query::create()->from('User')->count();

        $this->assertEquals(0, $count);
        $this->seedUsers();
        $this->assertSame(4, $this->query->from('User u LEFT JOIN u.Group g LEFT JOIN u.Phonenumber p')->count());
    }

    private function seedUsers(): void
    {
        $both                                        = new User();
        $both->name                                  = 'Ada';
        $both->Group[0]->name                        = 'Books';
        $both->Group[0]->Phonenumber[0]->phonenumber = '900';
        $both->Group[1]->name                        = 'Music';
        $both->Phonenumber[0]->phonenumber           = '101';
        $both->Phonenumber[1]->phonenumber           = '102';
        $both->save();

        $member                 = new User();
        $member->name           = 'Ben';
        $member->Group[0]->name = 'Art';
        $member->save();

        $caller                              = new User();
        $caller->name                        = 'Clara';
        $caller->Phonenumber[0]->phonenumber = '103';
        $caller->save();

        $this->objTable->create(array('name' => 'Dan'))->save();
        $this->conn->clear();
    }

    public function testLeftJoin(): void
    {
        $this->seedUsers();
        $q = new Doctrine_Query();

        $q->from('User u LEFT JOIN u.Group');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id, e2.id AS e2__id, e2.name AS e2__name, e2.loginname AS e2__loginname, e2.password AS e2__password, e2.type AS e2__type, e2.created AS e2__created, e2.updated AS e2__updated, e2.email_id AS e2__email_id FROM entity e LEFT JOIN groupuser g ON (e.id = g.user_id) LEFT JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->orderBy('u.name')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Ada', 'Ben', 'Clara', 'Dan'), array_column($rows, 'name'));
        $this->assertEqualsCanonicalizing(array('Books', 'Music'), array_column($rows[0]['Group'], 'name'));
        $this->assertSame(array(), $rows[2]['Group']);
    }

    public function testDefaultJoinIsLeftJoin(): void
    {
        $this->seedUsers();
        $q = new Doctrine_Query();

        $q->from('User u JOIN u.Group');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id, e2.id AS e2__id, e2.name AS e2__name, e2.loginname AS e2__loginname, e2.password AS e2__password, e2.type AS e2__type, e2.created AS e2__created, e2.updated AS e2__updated, e2.email_id AS e2__email_id FROM entity e LEFT JOIN groupuser g ON (e.id = g.user_id) LEFT JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->orderBy('u.name')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Ada', 'Ben', 'Clara', 'Dan'), array_column($rows, 'name'));
        $this->assertEqualsCanonicalizing(array('Books', 'Music'), array_column($rows[0]['Group'], 'name'));
        $this->assertSame(array(), $rows[2]['Group']);
    }

    public function testInnerJoin(): void
    {
        $this->seedUsers();
        $q = new Doctrine_Query();

        $q->from('User u INNER JOIN u.Group');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id, e2.id AS e2__id, e2.name AS e2__name, e2.loginname AS e2__loginname, e2.password AS e2__password, e2.type AS e2__type, e2.created AS e2__created, e2.updated AS e2__updated, e2.email_id AS e2__email_id FROM entity e INNER JOIN groupuser g ON (e.id = g.user_id) INNER JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->orderBy('u.name')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Ada', 'Ben'), array_column($rows, 'name'));
        $this->assertEqualsCanonicalizing(array('Books', 'Music'), array_column($rows[0]['Group'], 'name'));
    }

    public function testMultipleLeftJoin(): void
    {
        $this->seedUsers();
        $q = new Doctrine_Query();

        $q->from('User u LEFT JOIN u.Group LEFT JOIN u.Phonenumber');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id, e2.id AS e2__id, e2.name AS e2__name, e2.loginname AS e2__loginname, e2.password AS e2__password, e2.type AS e2__type, e2.created AS e2__created, e2.updated AS e2__updated, e2.email_id AS e2__email_id, p.id AS p__id, p.phonenumber AS p__phonenumber, p.entity_id AS p__entity_id FROM entity e LEFT JOIN groupuser g ON (e.id = g.user_id) LEFT JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->orderBy('u.name')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Ada', 'Ben', 'Clara', 'Dan'), array_column($rows, 'name'));
        $this->assertEqualsCanonicalizing(array('Books', 'Music'), array_column($rows[0]['Group'], 'name'));
        $this->assertSame(array(), $rows[2]['Group']);
        $this->assertEqualsCanonicalizing(array('101', '102'), array_column($rows[0]['Phonenumber'], 'phonenumber'));
        $this->assertSame(array(), $rows[1]['Phonenumber']);
    }

    public function testMultipleLeftJoinWithRecordHydration(): void
    {
        $this->seedUsers();
        $q = new Doctrine_Query();

        $q->from('User u LEFT JOIN u.Group LEFT JOIN u.Phonenumber');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id, e2.id AS e2__id, e2.name AS e2__name, e2.loginname AS e2__loginname, e2.password AS e2__password, e2.type AS e2__type, e2.created AS e2__created, e2.updated AS e2__updated, e2.email_id AS e2__email_id, p.id AS p__id, p.phonenumber AS p__phonenumber, p.entity_id AS p__entity_id FROM entity e LEFT JOIN groupuser g ON (e.id = g.user_id) LEFT JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->orderBy('u.name')->execute()->toArray();
        $this->assertSame(array('Ada', 'Ben', 'Clara', 'Dan'), array_column($rows, 'name'));
        $this->assertEqualsCanonicalizing(array('Books', 'Music'), array_column($rows[0]['Group'], 'name'));
        $this->assertSame(array(), $rows[2]['Group']);
        $this->assertEqualsCanonicalizing(array('101', '102'), array_column($rows[0]['Phonenumber'], 'phonenumber'));
        $this->assertSame(array(), $rows[1]['Phonenumber']);
    }

    public function testMultipleInnerJoin(): void
    {
        $this->seedUsers();
        $q = new Doctrine_Query();

        $q->select('u.name')->from('User u INNER JOIN u.Group INNER JOIN u.Phonenumber');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e INNER JOIN groupuser g ON (e.id = g.user_id) INNER JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 INNER JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->orderBy('u.name')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Ada'), array_column($rows, 'name'));
    }

    public function testCommaAfterInnerJoinRequiresBothRelations(): void
    {
        $this->seedUsers();
        $q = new Doctrine_Query();

        $q->select('u.name')->from('User u INNER JOIN u.Group, u.Phonenumber');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e INNER JOIN groupuser g ON (e.id = g.user_id) INNER JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 INNER JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->orderBy('u.name')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Ada'), array_column($rows, 'name'));
    }

    public function testMixingOfJoins(): void
    {
        $this->seedUsers();
        $q = new Doctrine_Query();

        $q->select('u.name, g.name, p.phonenumber')->from('User u INNER JOIN u.Group g LEFT JOIN u.Phonenumber p');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e2.id AS e2__id, e2.name AS e2__name, p.id AS p__id, p.phonenumber AS p__phonenumber FROM entity e INNER JOIN groupuser g ON (e.id = g.user_id) INNER JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->orderBy('u.name')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Ada', 'Ben'), array_column($rows, 'name'));
        $this->assertEqualsCanonicalizing(array('101', '102'), array_column($rows[0]['Phonenumber'], 'phonenumber'));
        $this->assertSame(array(), $rows[1]['Phonenumber']);
    }

    public function testMixingOfJoins2(): void
    {
        $this->seedUsers();
        $q = new Doctrine_Query();

        $q->select('u.name, g.name, p.phonenumber')->from('User u INNER JOIN u.Group g LEFT JOIN g.Phonenumber p');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e2.id AS e2__id, e2.name AS e2__name, p.id AS p__id, p.phonenumber AS p__phonenumber FROM entity e INNER JOIN groupuser g ON (e.id = g.user_id) INNER JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 LEFT JOIN phonenumber p ON e2.id = p.entity_id WHERE (e.type = 0)', $q->getSqlQuery());
        $rows = $q->orderBy('u.name')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Ada', 'Ben'), array_column($rows, 'name'));
        $groups = array_column($rows[0]['Group'], null, 'name');
        $this->assertSame(array('900'), array_column($groups['Books']['Phonenumber'], 'phonenumber'));
        $this->assertSame(array(), $groups['Music']['Phonenumber']);
        $this->assertSame(array(), $rows[1]['Group'][0]['Phonenumber']);
    }
}
