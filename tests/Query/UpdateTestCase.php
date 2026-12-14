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
 * Doctrine_Query_Delete_TestCase
 * This test case is used for testing DQL UPDATE queries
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
class Doctrine_Query_UpdateTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
        $this->conn->exec("INSERT INTO entity (id, name, type) VALUES (2, 'group', 1), (5, 'first', 0), (7, 'last', 0)");
    }

    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'EnumTest');
        parent::prepareTables();
    }

    public function testUpdateAllWithColumnAggregationInheritance(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery("UPDATE User u SET u.name = 'someone'");

        $this->assertEquals("UPDATE entity SET name = 'someone' WHERE (type = 0)", $q->getSqlQuery());

        $q = new Doctrine_Query();

        $q->update('User u')->set('u.name', "'someone'");

        $this->assertEquals("UPDATE entity SET name = 'someone' WHERE (type = 0)", $q->getSqlQuery());
        $this->assertSame(2, $q->execute());
        $this->assertSame(array('group', 'someone', 'someone'), $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    public function testUpdateWorksWithMultipleColumns(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery("UPDATE User u SET u.name = 'someone', u.email_id = 5");

        $this->assertEquals("UPDATE entity SET name = 'someone', email_id = 5 WHERE (type = 0)", $q->getSqlQuery());

        $q = new Doctrine_Query();

        $q->update('User u')->set('u.name', "'someone'")->set('u.email_id', 5);

        $this->assertEquals("UPDATE entity SET name = 'someone', email_id = 5 WHERE (type = 0)", $q->getSqlQuery());
        $this->conn->exec("INSERT INTO email (id, address) VALUES (5, 'new@example.com')");
        $this->assertSame(2, $q->execute());
        $this->assertSame(array(null, 5, 5), $this->conn->fetchColumn('SELECT email_id FROM entity ORDER BY id'));
        $this->assertSame(array('group', 'someone', 'someone'), $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    public function testUpdateSupportsConditions(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery("UPDATE User u SET u.name = 'someone' WHERE u.id = 5");

        $this->assertEquals("UPDATE entity SET name = 'someone' WHERE (id = 5 AND (type = 0))", $q->getSqlQuery());
        $this->assertSame(1, $q->execute());
        $this->assertSame(array('group', 'someone', 'last'), $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    public function testUpdateSupportsColumnReferencing(): void
    {
        $q = new Doctrine_Query();

        $q->update('User u')->set('u.id', 'u.id + 1');

        $this->assertEquals('UPDATE entity SET id = id + 1 WHERE (type = 0)', $q->getSqlQuery());
        $this->assertSame(2, $q->execute());
        $this->assertSame(array(2, 6, 8), $this->conn->fetchColumn('SELECT id FROM entity ORDER BY id'));
    }

    public function testBoundUpdateKeepsSetAndWhereParametersSeparate(): void
    {
        $query = Doctrine_Query::create()->update('User u')
            ->set('u.name', '?', "O'Neil")
            ->set('u.loginname', '?', '007')
            ->where('u.name = ?', 'first')
            ->andWhere('u.id = ?', 5);

        $this->assertSame(1, $query->execute());
        $this->assertSame(array("O'Neil", '007'), $this->conn->fetchArray('SELECT name, loginname FROM entity WHERE id = 5'));
        $this->assertSame(0, $query->execute());
    }

    public function testUpdateSupportsComplexExpressions(): void
    {
        $q = new Doctrine_Query();
        $q->update('User u')->set('u.name', "CONCAT(?, CONCAT(':', SUBSTRING(u.name, LOCATE(':', u.name)+1, LENGTH(u.name) - LOCATE(':', u.name)+1)))", array('gblanco'))
              ->where('u.id IN (SELECT u2.id FROM User u2 WHERE u2.name = ?) AND u.email_id = ?', array('guilhermeblanco', 5));
        $this->assertEquals("UPDATE entity SET name = CONCAT(?, CONCAT(':', SUBSTRING(name, LOCATE(':', name)+1, LENGTH(name) - LOCATE(':', name)+1))) WHERE (id IN (SELECT e2.id AS e2__id FROM entity e2 WHERE (e2.name = ? AND (e2.type = 0))) AND email_id = ?) AND (type = 0)", $q->getSqlQuery());
    }

    public function testUpdateSupportsNullSetting(): void
    {
        $user            = new User();
        $user->name      = 'jon';
        $user->loginname = 'jwage';
        $user->password  = 'changeme';
        $user->save();

        $id = $user->id;
        $user->free();

        $q = Doctrine_Query::create()
                ->update('User u')
                ->set('u.name', 'NULL')
                ->where('u.id = ?', $id);

        $this->assertEquals('UPDATE entity SET name = NULL WHERE (id = ? AND (type = 0))', $q->getSqlQuery());

        $this->assertSame(1, $q->execute());

        $user = Doctrine_Query::create()
                    ->from('User u')
                    ->where('u.id = ?', $id)
                    ->fetchOne();
        self::assertInstanceOf(User::class, $user);

        $this->assertNull($user->name);
        $this->assertSame('jwage', $user->loginname);
    }

    public function testEnumAndAnotherColumnUpdate(): void
    {
        $enumTest         = new EnumTest();
        $enumTest->status = 'open';
        $enumTest->text   = 'test';
        $enumTest->save();

        $id = $enumTest->id;
        $enumTest->free();

        $q = Doctrine_Query::create()
                ->update('EnumTest t')
                ->set('status', '?', 'closed')
                ->set('text', '?', 'test2')
                ->where('t.id = ?', $id);
        $this->assertSame(1, $q->execute());

        $this->assertEquals('UPDATE enum_test SET status = ?, text = ? WHERE (id = ?)', $q->getSqlQuery());

        $enumTest = Doctrine_Query::create()
                        ->from('EnumTest t')
                        ->where('t.id = ?', $id)
                        ->fetchOne();
        self::assertInstanceOf(EnumTest::class, $enumTest);

        $this->assertEquals('closed', $enumTest->status);
        $this->assertEquals('test2', $enumTest->text);
    }
}
