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
 * Doctrine_Query_DeleteTestCase
 * This test case is used for testing DQL DELETE queries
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
class Doctrine_Query_DeleteTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables()
    {
        $this->tables = ['Email', 'Entity', 'DeleteTestModel'];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->conn->exec("INSERT INTO entity (id, name, type) VALUES (1, 'first', 0), (2, 'group', 1), (3, 'last', 0)");
    }

    #[Group('database')]
    public function testDeleteAllWithColumnAggregationInheritance(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('DELETE FROM User');

        $this->assertEquals('DELETE FROM entity WHERE (type = 0)', $q->getSqlQuery());

        $q = new Doctrine_Query();

        $q->delete()->from('User');

        $this->assertEquals('DELETE FROM entity WHERE (type = 0)', $q->getSqlQuery());
        $this->assertSame(2, $q->execute());
        $this->assertSame(['group'], $this->conn->fetchColumn('SELECT name FROM entity'));
    }

    #[Group('database')]
    public function testDeleteAll(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('DELETE FROM Entity');

        $this->assertEquals('DELETE FROM entity', $q->getSqlQuery());

        $q = new Doctrine_Query();

        $q->delete()->from('Entity');

        $this->assertEquals('DELETE FROM entity', $q->getSqlQuery());
        $this->assertSame(3, $q->execute());
        $this->assertCount(0, $this->conn->query('FROM Entity'));
    }

    #[Group('database')]
    public function testDeleteWithCondition(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('DELETE FROM Entity WHERE id = 3');

        $this->assertEquals('DELETE FROM entity WHERE (id = 3)', $q->getSqlQuery());

        $q = new Doctrine_Query();

        $q->delete()->from('Entity')->where('id = 3');

        $this->assertEquals('DELETE FROM entity WHERE (id = 3)', $q->getSqlQuery());
        $this->assertSame(1, $q->execute());
        $this->assertSame(['first', 'group'], $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    #[Group('database')]
    public function testDeleteWithBoundIdsRespectsInheritance(): void
    {
        $query = Doctrine_Query::create()->delete('User u')->whereIn('u.id', [2, 3]);
        $this->assertSame(1, $query->execute());
        $this->assertSame(['first', 'group'], $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    public function testDeleteWithLimit(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('DELETE FROM Entity LIMIT 20');

        $this->assertEquals('DELETE FROM entity LIMIT 20', $q->getSqlQuery());

        $q = new Doctrine_Query();

        $q->delete()->from('Entity')->limit(20);

        $this->assertEquals('DELETE FROM entity LIMIT 20', $q->getSqlQuery());
    }

    public function testDeleteWithLimitAndOffset(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('DELETE FROM Entity LIMIT 10 OFFSET 20');

        $this->assertEquals('DELETE FROM entity LIMIT 10 OFFSET 20', $q->getSqlQuery());

        $q = new Doctrine_Query();

        $q->delete()->from('Entity')->limit(10)->offset(20);

        $this->assertEquals('DELETE FROM entity LIMIT 10 OFFSET 20', $q->getSqlQuery());
    }

    #[Group('database')]
    public function testDeleteWithFromInDeleteFunction(): void
    {
        $q = Doctrine_Core::getTable('Entity')->createQuery()->delete();
        $this->assertEquals('DELETE FROM Entity', $q->getDql());
        $q = Doctrine_Query::create()->delete('Entity');
        $this->assertEquals('DELETE FROM Entity', $q->getDql());

        $q = Doctrine_Core::getTable('DeleteTestModel')->createQuery()->delete('DeleteTestModel');
        $this->assertEquals('DELETE FROM DeleteTestModel', $q->getDql());
        $this->assertEquals('DELETE FROM delete_test_model', $q->getSqlQuery());
        $this->conn->getTable('DeleteTestModel')->create(['name' => 'example'])->save();
        $this->assertSame(1, $q->execute());
        $this->assertSame(0, $q->execute());
    }
}

class DeleteTestModel extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
    }
}
