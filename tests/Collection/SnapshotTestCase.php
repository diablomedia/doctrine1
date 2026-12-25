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
 * Doctrine_Collection_SnapshotTestCase
 *
 * This test case is used for testing the snapshot functionality
 * of the Doctrine_Collection
 *
 * Snapshots are used for counting the diff between original and changed
 * state of the collection.
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Collection_SnapshotTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity', 'Phonenumber', 'Groupuser', 'Account'];

        parent::prepareTables();
    }

    public function testLaterCommitSnapshotsPreviouslyRolledBackCollections(): void
    {
        $rolledBack            = new Doctrine_Collection('Account');
        $rolledBack[0]->amount = 21;
        $this->conn->beginTransaction();
        $rolledBack->save($this->conn);
        self::assertSame([21], $this->conn->fetchColumn('SELECT amount FROM account'));
        self::assertTrue($this->conn->rollback());
        self::assertSame([], $this->conn->fetchColumn('SELECT amount FROM account'));
        self::assertCount(1, $rolledBack->getInsertDiff());

        $committed            = new Doctrine_Collection('Account');
        $committed[0]->amount = 42;
        $this->conn->beginTransaction();
        $committed->save($this->conn);
        self::assertCount(1, $committed->getInsertDiff());
        $this->conn->commit();

        self::assertSame([42], $this->conn->fetchColumn('SELECT amount FROM account'));
        self::assertCount(0, $committed->getInsertDiff());
        self::assertSame([$rolledBack[0]], $rolledBack->getSnapshot());
        self::assertSame([], $rolledBack->getInsertDiff());
    }

    public function testDiffDistinguishesUnsavedRecordsWithIdenticalValues(): void
    {
        $table = $this->conn->getTable('Account');
        $original = $table->create(['amount' => 42]);
        $replacement = $table->create(['amount' => 42]);

        $collection = new Doctrine_Collection($table);
        $collection->set(0, $original);
        $collection->takeSnapshot();
        $collection->set(0, $replacement);

        self::assertSame([$original], $collection->getDeleteDiff());
        self::assertSame([$replacement], $collection->getInsertDiff());
    }

    public function testDiffForSimpleCollection(): void
    {
        $q = Doctrine_Query::create()->from('User u')->orderby('u.id');

        $coll = $q->execute();
        self::assertInstanceOf(Doctrine_Collection::class, $coll);
        $this->assertCount(8, $coll);

        // Keep the second user, who is still referenced by a group membership.
        unset($coll[0]);
        unset($coll[2]);

        $coll->offsetGet(null)->name = 'new user';

        $this->assertCount(7, $coll);
        $this->assertCount(8, $coll->getSnapshot());

        $count = $this->conn->count();

        $coll->save();

        $this->connection->clear();
        $coll = Doctrine_Query::create()->from('User u')->execute();
        $this->assertCount(7, $coll);
    }

    public function testDiffForOneToManyRelatedCollection(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u LEFT JOIN u.Phonenumber p')
             ->where('u.id = 8');

        $coll = $q->execute();

        $this->assertCount(1, $coll);

        $this->assertEquals(3, $coll[0]->Phonenumber->count());
        $this->assertInstanceOf(Doctrine_Collection::class, $coll[0]->Phonenumber);

        unset($coll[0]->Phonenumber[0]);
        $coll[0]->Phonenumber->remove(2);

        $this->assertCount(3, $coll[0]->Phonenumber->getSnapshot());
        $coll[0]->save();

        $this->assertEquals(1, $coll[0]->Phonenumber->count());

        $this->connection->clear();

        $q = new Doctrine_Query();
        $q = Doctrine_Query::create()->from('User u LEFT JOIN u.Phonenumber p')->where('u.id = 8');

        $coll = $q->execute();

        $this->assertEquals(1, $coll[0]->Phonenumber->count());
    }

    public function testDiffForManyToManyRelatedCollection(): void
    {
        $user                 = new User();
        $user->name           = 'zYne';
        $user->Group[0]->name = 'PHP';
        $user->Group[1]->name = 'Web';
        $user->save();

        $this->connection->clear();

        $users = Doctrine_Query::create()->from('User u LEFT JOIN u.Group g')
                 ->where('u.id = ' . $user->id)->orderBy('g.id')->execute();

        $this->assertEquals('PHP', $users[0]->Group[0]->name);
        $this->assertEquals('Web', $users[0]->Group[1]->name);
        $this->assertCount(2, $user->Group->getSnapshot());
        unset($user->Group[0]);

        $user->save();
        $this->assertCount(1, $user->Group);

        $this->assertCount(1, $user->Group->getSnapshot());
        unset($user->Group[1]);
        $this->assertCount(1, $user->Group->getSnapshot());

        $count = count($this->conn);
        $user->save();

        $this->assertCount(0, $user->Group->getSnapshot());

        $this->conn->clear();

        $users = Doctrine_Query::create()->from('User u LEFT JOIN u.Group g')
                 ->where('u.id = ' . $user->id)->execute();

        $this->assertCount(0, $user->Group);
    }
}
