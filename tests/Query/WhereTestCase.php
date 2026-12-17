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
 * Doctrine_Query_WhereTestCase
 * This test case is used for testing DQL WHERE part functionality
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
class Doctrine_Query_WhereTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
        $user       = new User();
        $user->name = 'someone';
        $user->save();
        $user       = new User();
        $user->name = 'someone.2';
        $user->save();
    }

    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity', 'Groupuser', 'Account'];
        parent::prepareTables();
    }

    public function testBetweenAndNotBetweenKeepTheirOwnAndSeparators(): void
    {
        $query = $this->query->select('u.id')->from('User u')
            ->where('u.id BETWEEN 1 AND 3 AND u.id NOT BETWEEN 2 AND 4');
        $sql = $query->getSqlQuery();
        self::assertIsString($sql);
        self::assertStringContainsString('(e.id BETWEEN 1 AND 3 AND e.id NOT BETWEEN 2 AND 4)', $sql);
        $rows = $query->fetchArray();
        self::assertIsArray($rows);
        self::assertSame([1], array_column($rows, 'id'));
    }

    public function testDirectParameterSetting(): void
    {

        $q = new Doctrine_Query();

        $q->from('User')->addWhere('User.id = ?', 1);

        $users = $q->execute();

        $this->assertCount(1, $users);
        $this->assertEquals('someone', $users[0]->name);
    }

    public function testFunctionalExpressionAreSupportedInWherePart(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name')->from('User u')->addWhere('TRIM(u.name) = ?', 'someone');

        $users = $q->execute();

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e WHERE (TRIM(e.name) = ? AND (e.type = 0))', $q->getSqlQuery());
        $this->assertCount(1, $users);
        $this->assertEquals('someone', $users[0]->name);
    }

    public function testArithmeticExpressionAreSupportedInWherePart(): void
    {
        $this->connection->clear();

        $account         = new Account();
        $account->amount = 1000;
        $account->save();
        $this->conn->getTable('Account')->create(['amount' => 2000])->save();

        $q = new Doctrine_Query();

        $q->from('Account a')->addWhere('((a.amount + 5000) * a.amount + 3) < 10000000');

        $accounts = $q->execute();

        $this->assertEquals('SELECT a.id AS a__id, a.entity_id AS a__entity_id, a.amount AS a__amount FROM account a WHERE (((a.amount + 5000) * a.amount + 3) < 10000000)', $q->getSqlQuery());
        $this->assertEquals(1, $accounts->count());
        $this->assertEquals(1000, $accounts[0]->amount);
    }

    public function testDirectMultipleParameterSetting(): void
    {

        $q = new Doctrine_Query();

        $q->from('User')->addWhere('User.id IN (?, ?)', [1, 2])->orderBy('User.id');

        $users = $q->execute();

        $this->assertCount(2, $users);
        $this->assertEquals('someone', $users[0]->name);
        $this->assertEquals('someone.2', $users[1]->name);
    }

    public function testExceptionIsThrownWhenParameterIsNull(): void
    {
        $this->expectException(Doctrine_Query_Exception::class);
        Doctrine_Query::create()->delete('User')->whereIn('User.id', null)->execute();
    }

    public function testDirectMultipleParameterSetting2(): void
    {
        $q = Doctrine_Query::create()
            ->from('User')
            ->where('User.id IN (?, ?)', [1, 2])
            ->orderBy('User.id');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.id IN (?, ?) AND (e.type = 0)) ORDER BY e.id', $q->getSqlQuery());

        $users = $q->execute();

        $this->assertCount(2, $users);
        $this->assertEquals('someone', $users[0]->name);
        $this->assertEquals('someone.2', $users[1]->name);

        // Replacing the predicate must also discard the original bindings.
        $q->where('User.id = ?', 2);
        $this->assertSame([2], $q->getFlattenedParams());
        $this->assertSame(['someone.2'], Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'name'));
    }

    public function testNotInExpression(): void
    {
        $q = new Doctrine_Query();

        $q->from('User u')->addWhere('u.id NOT IN (?)', [1]);
        $users = $q->execute();

        $this->assertCount(1, $users);
        $this->assertEquals('someone.2', $users[0]->name);
    }

    private function createGroupMember(): User
    {
        $user                 = new User();
        $user->name           = 'someone with a group';
        $user->Group[0]->name = 'some group';
        $user->save();

        return $user;
    }

    public function testExistsExpression(): void
    {
        $this->createGroupMember();
        $q = new Doctrine_Query();

        // find all users which have groups
        $q->from('User u')->where('EXISTS (SELECT g.id FROM Groupuser g WHERE g.user_id = u.id)');
        $users = $q->execute();

        $this->assertCount(1, $users);
        $this->assertEquals('someone with a group', $users[0]->name);
    }

    public function testNotExistsExpression(): void
    {
        $q = new Doctrine_Query();

        $this->createGroupMember();
        $q->from('User u')->where('NOT EXISTS (SELECT Groupuser.id FROM Groupuser WHERE Groupuser.user_id = u.id)')->orderBy('u.id');
        $users = $q->execute();
        $this->assertCount(2, $users);
        $this->assertEquals('someone', $users[0]->name);
        $this->assertEquals('someone.2', $users[1]->name);
    }

    public function testComponentAliases(): void
    {
        $q = new Doctrine_Query();

        $q->from('User u')->addWhere('u.id IN (?, ?)', [1,2])->orderBy('u.id');

        $users = $q->execute();

        $this->assertCount(2, $users);
        $this->assertEquals('someone', $users[0]->name);
        $this->assertEquals('someone.2', $users[1]->name);
    }

    public function testComponentAliases2(): void
    {
        $q = new Doctrine_Query();

        $q->from('User u')->addWhere('u.name = ?', ['someone']);

        $users = $q->execute();

        $this->assertCount(1, $users);
        $this->assertEquals('someone', $users[0]->name);
    }

    public function testOperatorWithNoTrailingSpaces(): void
    {
        $q = new Doctrine_Query();

        $q->select('User.id')->from('User')->where("User.name='someone'");

        $users = $q->execute();
        $this->assertCount(1, $users);

        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE (e.name = 'someone' AND (e.type = 0))", $q->getSqlQuery());
    }

    public function testOperatorWithNoTrailingSpaces2(): void
    {
        $q = new Doctrine_Query();

        $q->select('User.id')->from('User')->where("User.name='foo.bar'");

        $users = $q->execute();
        $this->assertCount(0, $users);

        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE (e.name = 'foo.bar' AND (e.type = 0))", $q->getSqlQuery());
    }

    public function testOperatorWithSingleTrailingSpace(): void
    {
        $q = new Doctrine_Query();

        $q->select('User.id')->from('User')->where("User.name= 'foo.bar'");

        $users = $q->execute();
        $this->assertCount(0, $users);

        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE (e.name = 'foo.bar' AND (e.type = 0))", $q->getSqlQuery());
    }

    public function testOperatorWithSingleTrailingSpace2(): void
    {
        $q = new Doctrine_Query();

        $q->select('User.id')->from('User')->where("User.name ='foo.bar'");

        $users = $q->execute();
        $this->assertCount(0, $users);

        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE (e.name = 'foo.bar' AND (e.type = 0))", $q->getSqlQuery());
    }

    public function testDeepComponentReferencingIsSupported(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.id')->from('User u')->where("u.Group.name ='some group'");

        $this->assertEquals("SELECT e.id AS e__id FROM entity e LEFT JOIN groupuser g ON (e.id = g.user_id) LEFT JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 WHERE (e2.name = 'some group' AND (e.type = 0))", $q->getSqlQuery());
        $member = $this->createGroupMember();
        $this->assertSame([(int) $member->id], Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testDeepComponentReferencingIsSupported2(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.id')->from('User u')->addWhere("u.Group.name ='some group'");

        $this->assertEquals("SELECT e.id AS e__id FROM entity e LEFT JOIN groupuser g ON (e.id = g.user_id) LEFT JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 WHERE (e2.name = 'some group' AND (e.type = 0))", $q->getSqlQuery());
        $member = $this->createGroupMember();
        $this->assertSame([(int) $member->id], Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testLiteralValueAsInOperatorOperandIsSupported(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.id')->from('User u')->where('1 IN (1, 2)');

        $this->assertEquals('SELECT e.id AS e__id FROM entity e WHERE (1 IN (1, 2) AND (e.type = 0))', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing([1, 2], Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testCorrelatedSubqueryWithInOperatorIsSupported(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.id')->from('User u')->where('u.name IN (SELECT u2.name FROM User u2 WHERE u2.id = u.id)');

        $this->assertEquals('SELECT e.id AS e__id FROM entity e WHERE (e.name IN (SELECT e2.name AS e2__name FROM entity e2 WHERE (e2.id = e.id AND (e2.type = 0))) AND (e.type = 0))', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing([1, 2], Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['IN'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['NOT IN'])]
    public function testNamedParameterInPlaceOfAListIsRejected(string $operator): void
    {
        $this->expectException(Doctrine_Query_Exception::class);
        $this->expectExceptionMessage("Cannot use $operator with a named parameter");
        $this->query->from('User u')->where("u.id $operator :ids")->getSqlQuery();
    }
}
