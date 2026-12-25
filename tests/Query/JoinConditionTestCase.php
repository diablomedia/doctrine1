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
 * Doctrine_Query_JoinConditionTestCase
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
class Doctrine_Query_JoinConditionTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testJoinConditionKeepsInListsWhenExpressionPortabilityIsEnabled(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_EXPR);
        $query = $this->query->select('u.id')->from('User u')
            ->leftJoin('u.Phonenumber p WITH p.id IN (1, 2)');
        $sql = $query->getSqlQuery();
        self::assertIsString($sql);
        self::assertStringContainsString('AND (p.id IN (1, 2))', $sql);
    }

    public function testJoinConditionsAreSupportedForOneToManyLeftJoins(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery("SELECT u.name, p.id FROM User u LEFT JOIN u.Phonenumber p ON p.phonenumber = '123 123'");

        $this->assertEquals("SELECT e.id AS e__id, e.name AS e__name, p.id AS p__id FROM entity e LEFT JOIN phonenumber p ON (p.phonenumber = '123 123') WHERE (e.type = 0)", $q->getSqlQuery());
        // ON replaces the relation predicate, so all matching numbers join to each user.
        $users = $q->fetchArray();
        $this->assertCount(8, $users);
        foreach ($users as $user) {
            $this->assertCount(4, $user['Phonenumber']);
        }
    }

    public function testJoinConditionsAreSupportedForOneToManyInnerJoins(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery("SELECT u.name, p.id FROM User u INNER JOIN u.Phonenumber p ON p.phonenumber = '123 123'");

        $this->assertEquals("SELECT e.id AS e__id, e.name AS e__name, p.id AS p__id FROM entity e INNER JOIN phonenumber p ON (p.phonenumber = '123 123') WHERE (e.type = 0)", $q->getSqlQuery());
        $users = $q->fetchArray();
        $this->assertCount(8, $users);
        foreach ($users as $user) {
            $this->assertCount(4, $user['Phonenumber']);
        }
    }

    public function testJoinConditionsAreSupportedForManyToManyLeftJoins(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.name, g.id FROM User u LEFT JOIN u.Group g ON g.id > 2');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e2.id AS e2__id FROM entity e LEFT JOIN groupuser g ON (e.id = g.user_id) LEFT JOIN entity e2 ON (e2.id > 2) AND e2.type = 1 WHERE (e.type = 0)', $q->getSqlQuery());
        $users = $q->fetchArray();
        $this->assertCount(8, $users);
        foreach ($users as $user) {
            $this->assertSame([3], array_column($user['Group'], 'id'));
        }
    }

    public function testJoinConditionsAreSupportedForManyToManyInnerJoins(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.name, g.id FROM User u INNER JOIN u.Group g ON g.id > 2');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e2.id AS e2__id FROM entity e INNER JOIN groupuser g ON (e.id = g.user_id) INNER JOIN entity e2 ON (e2.id > 2) AND e2.type = 1 WHERE (e.type = 0)', $q->getSqlQuery());
        $users = $q->fetchArray();
        self::assertIsArray($users);
        $this->assertSame(['Arnold Schwarzenegger'], array_column($users, 'name'));
        $this->assertSame([3], array_column($users[0]['Group'], 'id'));
    }

    public function testJoinConditionsWithClauseAndAliases(): void
    {
        $user = $this->objTable->find(4);
        self::assertInstanceOf(User::class, $user);
        $user->name = '789 789';
        $user->save();

        $q = new Doctrine_Query();
        $q->parseDqlQuery('SELECT a.name, b.id FROM User a LEFT JOIN a.Phonenumber b ON a.name = b.phonenumber');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, p.id AS p__id FROM entity e LEFT JOIN phonenumber p ON (e.name = p.phonenumber) WHERE (e.type = 0)', $q->getSqlQuery());
        $users = $q->fetchArray();
        $this->assertCount(8, $users);
        $matches = array_filter($users, static fn($user) => count($user['Phonenumber']) > 0);
        $this->assertSame(['789 789'], array_column($matches, 'name'));
        $this->assertCount(1, array_values($matches)[0]['Phonenumber']);
    }

    public function testJoinWithConditionAndNotInClause(): void
    {
        // Related to ticket #1329
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT a.name, b.id FROM User a LEFT JOIN a.Phonenumber b WITH a.id NOT IN (4, 5, 6)');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, p.id AS p__id FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id AND (e.id NOT IN (4, 5, 6)) WHERE (e.type = 0)', $q->getSqlQuery());
        $users = $q->orderBy('a.id')->fetchArray();
        self::assertIsArray($users);
        $this->assertSame([0, 0, 0, 1, 3, 1, 3, 1], array_map('count', array_column($users, 'Phonenumber')));
    }
}
