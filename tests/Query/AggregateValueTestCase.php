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
 * Doctrine_Query_AggregateValueTestCase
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
class Doctrine_Query_AggregateValueTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity', 'Phonenumber', 'QueryTest_Item'];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $users = new Doctrine_Collection('User');

        $users[0]->name                        = 'John';
        $users[0]->Phonenumber[0]->phonenumber = '123 123';
        $users[0]->Phonenumber[1]->phonenumber = '222 222';
        $users[0]->Phonenumber[2]->phonenumber = '333 333';

        $users[1]->name                        = 'John';
        $users[2]->name                        = 'James';
        $users[2]->Phonenumber[0]->phonenumber = '222 344';
        $users[2]->Phonenumber[1]->phonenumber = '222 344';
        $users[3]->name                        = 'James';
        $users[3]->Phonenumber[0]->phonenumber = '123 123';

        $users->save();
    }

    #[Group('database')]
    public function testInitData(): void
    {
        $this->assertCount(4, $this->conn->query('FROM User'));
    }

    #[Group('database')]
    public function testRecordSupportsValueMapping(): void
    {
        $record = new User();

        try {
            $record->get('count');
            $this->fail();
        } catch (Doctrine_Exception $e) {
            $this->assertInstanceOf(Doctrine_Exception::class, $e);
        }

        $record->mapValue('count', 3);

        $i = $record->get('count');
        $this->assertEquals(3, $i);
    }

    #[Group('database')]
    public function testAggregateValueIsMappedToNewRecordOnEmptyResultSet(): void
    {
        $this->connection->clear();

        $q = new Doctrine_Query();

        $q->select('COUNT(u.id) count')->from('User u');
        $this->assertEquals('SELECT COUNT(e.id) AS e__0 FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());

        $users = $q->execute();

        $this->assertCount(1, $users);

        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $users[0]->state());
        $this->assertEquals(4, $users[0]->count);
        $empty = $q->where('u.id < ?', 0)->execute();
        $this->assertCount(1, $empty);
        $this->assertEquals(0, $empty[0]->count);
    }

    public function testAggregateValueIsMappedToRecord(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name, COUNT(u.id) count')->from('User u')->groupby('u.name');

        $users = $q->execute();

        $this->assertCount(2, $users);

        $this->assertEquals(Doctrine_Record::STATE_PROXY, $users[0]->state());
        $this->assertEquals(Doctrine_Record::STATE_PROXY, $users[1]->state());

        $this->assertEquals(2, $users[0]->count);
        $this->assertEquals(2, $users[1]->count);
    }

    public function testAggregateOrder(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name, COUNT(u.id) count')->from('User u')->groupby('u.name')->orderby('count');

        $users = $q->execute();

        $this->assertCount(2, $users);

        $this->assertEquals(Doctrine_Record::STATE_PROXY, $users[0]->state());
        $this->assertEquals(Doctrine_Record::STATE_PROXY, $users[1]->state());

        $this->assertEquals(2, $users[0]->count);
        $this->assertEquals(2, $users[1]->count);
    }

    #[Group('database')]
    public function testAggregateValueMappingSupportsLeftJoins(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name, COUNT(p.id) count')->from('User u')->leftJoin('u.Phonenumber p')->groupby('u.id')->orderBy('u.id');

        $users = $q->execute();

        $this->assertCount(4, $users);

        $this->assertEquals(3, $users[0]['count']);
        $this->assertEquals(0, $users[1]['count']);
        $this->assertEquals(2, $users[2]['count']);
        $this->assertEquals(1, $users[3]['count']);
    }

    #[Group('database')]
    public function testAggregateValueMappingSupportsLeftJoins2(): void
    {
        $q = new Doctrine_Query();

        $q->select('MAX(u.name), u.*, p.*')->from('User u')->leftJoin('u.Phonenumber p')->groupby('u.id, p.id');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id, p.id AS p__id, p.phonenumber AS p__phonenumber, p.entity_id AS p__entity_id, MAX(e.name) AS e__0 FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) GROUP BY e.id, p.id', $q->getSqlQuery());
        $users = $q->execute();

        $this->assertCount(4, $users);
    }

    #[Group('database')]
    public function testAggregateValueMappingSupportsMultipleValues(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name, COUNT(p.id) count, MAX(p.id) max')->from('User u')->innerJoin('u.Phonenumber p')->groupby('u.id')->orderBy('u.id');

        $users = $q->execute();
        $this->assertEquals(3, $users[0]->max);
        $this->assertEquals(3, $users[0]->count);
    }

    #[Group('database')]
    public function testAggregateValueMappingSupportsMultipleValues2(): void
    {
        $q = new Doctrine_Query();

        $q->select('COUNT(u.id) count, MAX(p.id) max')->from('User u')->innerJoin('u.Phonenumber p')->groupby('u.id')->orderBy('u.id');

        $users = $q->execute();

        $this->assertEquals(3, $users[0]['max']);
        $this->assertEquals(3, $users[0]['count']);
    }

    #[Group('database')]
    public function testAggregateValueMappingSupportsInnerJoins(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name, COUNT(p.id) count')->from('User u')->innerJoin('u.Phonenumber p')->groupby('u.id')->orderBy('u.id');

        $users = $q->execute();

        $this->assertCount(3, $users);

        $this->assertEquals(3, $users[0]->count);
        $this->assertEquals(2, $users[1]->count);
        $this->assertEquals(1, $users[2]->count);
    }

    #[Group('database')]
    public function testHavingCountAndFetchAgreeOnTheThreshold(): void
    {
        $query = Doctrine_Query::create()
            ->select('u.id, COUNT(p.id) AS total')
            ->from('User u')
            ->leftJoin('u.Phonenumber p')
            ->where('u.name = ?', 'John')
            ->groupBy('u.id')
            ->having('COUNT(p.id) > ?', 1);

        if ($this->conn instanceof Doctrine_Connection_Sqlite) {
            // In 4.x SQLite compares the integer aggregate against a text parameter (#514).
            self::assertSame(0, $query->count());
            self::assertSame([], $query->fetchArray());
            $query->having('COUNT(p.id) > 1');
        }

        $this->assertSame(1, $query->count());
        $rows = $query->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame([1], array_column($rows, 'id'));
        $this->assertEquals(3, $rows[0]['total']);
    }

    private function insertItems(): void
    {
        $items = $this->conn->getTable('QueryTest_Item');
        $items->create(['price' => '2.50', 'quantity' => 3])->save();
        $items->create(['price' => '1.25', 'quantity' => 2])->save();
    }

    #[Group('database')]
    public function testAggregateFunctionParser(): void
    {
        $q = new Doctrine_Query();
        $q->select('SUM(i.price)')->from('QueryTest_Item i');

        $this->assertEquals('SELECT SUM(q.price) AS q__0 FROM query_test__item q', $q->getSqlQuery());
        $this->insertItems();
        $this->assertEquals(3.75, $q->execute([], Doctrine_Core::HYDRATE_SINGLE_SCALAR));
    }

    #[Group('database')]
    public function testAggregateFunctionParser2(): void
    {
        $q = new Doctrine_Query();
        $q->select('SUM(i.price * i.quantity)')->from('QueryTest_Item i');

        $this->assertEquals('SELECT SUM(q.price * q.quantity) AS q__0 FROM query_test__item q', $q->getSqlQuery());
        $this->insertItems();
        $this->assertEquals(10, $q->execute([], Doctrine_Core::HYDRATE_SINGLE_SCALAR));
    }

    #[Group('database')]
    public function testAggregateFunctionParser3(): void
    {
        $q = new Doctrine_Query();
        $q->select('MOD(i.price, i.quantity)')->from('QueryTest_Item i');

        $this->assertEquals('SELECT MOD(q.price, q.quantity) AS q__0 FROM query_test__item q', $q->getSqlQuery());
        $this->conn->getTable('QueryTest_Item')->create(['price' => '17.00', 'quantity' => 5])->save();
        $this->assertEquals(2, $q->execute([], Doctrine_Core::HYDRATE_SINGLE_SCALAR));
    }

    #[Group('database')]
    public function testAggregateFunctionParser4(): void
    {
        $q = new Doctrine_Query();
        $q->select('CONCAT(i.price, i.quantity)')->from('QueryTest_Item i');

        $this->assertEquals('SELECT CONCAT(q.price, q.quantity) AS q__0 FROM query_test__item q', $q->getSqlQuery());
        $this->conn->getTable('QueryTest_Item')->create(['price' => '1.25', 'quantity' => 2])->save();
        $this->assertSame('1.252', $q->execute([], Doctrine_Core::HYDRATE_SINGLE_SCALAR));
    }

    #[Group('database')]
    public function testAggregateFunctionParsingSupportsMultipleComponentReferences(): void
    {
        $q = new Doctrine_Query();
        $q->select('SUM(i.price * i.quantity)')
          ->from('QueryTest_Item i');

        $this->assertEquals('SELECT SUM(q.price * q.quantity) AS q__0 FROM query_test__item q', $q->getSqlQuery());
        $this->insertItems();
        $q->where('i.quantity > ?', 2);
        $this->assertEquals(7.5, $q->execute([], Doctrine_Core::HYDRATE_SINGLE_SCALAR));
    }
}
