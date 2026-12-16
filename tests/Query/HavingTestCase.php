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
 * Doctrine_Query_HavingTestCase
 *
 * @package     Doctrine
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @version     $Revision$
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 */
#[\PHPUnit\Framework\Attributes\Group('query')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Query_HavingTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testHavingCompilesAnAggregateSubquery(): void
    {
        $query = $this->query->select('u.name')->from('User u')->groupBy('u.id, u.name')
            ->having('COUNT(u.id) > (SELECT COUNT(p.id) FROM Phonenumber p)');
        $sql = $query->getSqlQuery();
        self::assertIsString($sql);
        self::assertStringEndsWith('HAVING COUNT(e.id) > (SELECT COUNT(p.id) AS p__0 FROM phonenumber p)', $sql);
    }

    public function testAggregateFunctionsInHavingReturnValidSql(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p HAVING COUNT(p.id) > 2');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) HAVING COUNT(p.id) > 2', $q->getSqlQuery());
        $rows = $q->groupBy('u.id, u.name')->orderBy('u.id')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame([5, 8, 10], array_column($rows, 'id'));
    }

    public function testAggregateFunctionsInHavingReturnValidSql2(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery("SELECT u.name FROM User u LEFT JOIN u.Phonenumber p HAVING MAX(u.name) = 'zYne'");

        $this->assertEquals("SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) HAVING MAX(e.name) = 'zYne'", $q->getSqlQuery());
        $rows = $q->groupBy('u.id, u.name')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(['zYne'], array_column($rows, 'name'));
    }

    public function testAggregateFunctionsInHavingSupportMultipleParameters(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery("SELECT CONCAT(u.name, u.loginname) name FROM User u LEFT JOIN u.Phonenumber p HAVING name = 'xx'");
        $this->assertStringContainsString('HAVING', $q->getSqlQuery());
        $user = $this->objTable->create(['name' => 'x', 'loginname' => 'x']);
        $user->save();
        $rows = $q->groupBy('u.id, u.name, u.loginname')->fetchArray();
        $this->assertSame([['name' => 'xx']], $rows);
    }

    public function testReturnFuncIfNumeric(): void
    {
        $having = new Doctrine_Query_Having(new Doctrine_Query());
        $part   = $having->load('1');
        $this->assertEquals('1', trim($part));
    }
}
