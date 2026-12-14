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
 * Doctrine_RecordTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('record')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_RecordTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array(
            ...self::USER_TABLES, 'Account', 'Address', 'EntityAddress', 'EntityReference',
            'Element', 'TestError', 'Description', 'Task', 'Resource', 'Assignment',
            'Album', 'Book', 'GzipTest', 'UnderscoreColumn', 'NotNullTest',
        );
        parent::prepareTables();
    }

    public function testOne2OneForeign(): void
    {
        $this->conn->clear();
        $user       = new User();
        $user->name = 'Richard Linklater';

        $rel = $user->getTable()->getRelation('Account');

        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $rel);

        $account         = $user->Account;
        $account->amount = 1000;
        $this->assertInstanceOf(Account::class, $account);
        $this->assertEquals(Doctrine_Record::STATE_TDIRTY, $account->state());
        $this->assertEquals($account->entity_id->getOid(), $user->getOid());
        $this->assertEquals(1000, $account->amount);
        $this->assertEquals('Richard Linklater', $user->name);

        $user->save();
        $this->assertEquals($account->entity_id, $user->id);

        $user->refresh();

        $account = $user->Account;
        $this->assertInstanceOf(Account::class, $account);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $account->state());
        $this->assertEquals($account->entity_id, $user->id);
        $this->assertEquals(1000, $account->amount);
        $this->assertEquals('Richard Linklater', $user->name);


        $user            = new User();
        $user->name      = 'John Rambo';
        $account         = $user->Account;
        $account->amount = 2000;
        $this->assertEquals(array('id', 'entity_id', 'amount'), $account->getTable()->getColumnNames());

        $this->connection->flush();
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $user->state());
        $this->assertInstanceOf(Account::class, $account);

        $this->assertEquals(array('id', 'entity_id', 'amount'), $account->getTable()->getColumnNames());
        $this->assertEquals($account->entity_id, $user->id);
        $this->assertEquals(2000, $account->amount);


        $user = $user->getTable()->find($user->id);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $user->state());


        $account = $user->Account;
        $this->assertInstanceOf(Account::class, $account);

        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $account->state());
        $this->assertEquals(array('id', 'entity_id', 'amount'), $account->getTable()->getColumnNames());

        $this->assertEquals($account->entity_id, $user->id);
        $this->assertEquals(2000, $account->amount);
        $this->assertEquals('John Rambo', $user->name);
    }

    public function testIssetForPrimaryKey(): void
    {
        $this->assertTrue(isset($this->users[0]->id));
        $this->assertTrue(isset($this->users[0]['id']));
        $this->assertTrue($this->users[0]->contains('id'));

        $user = new User();

        $this->assertTrue(isset($user->id));
        $this->assertTrue(isset($user['id']));
        $this->assertTrue($user->contains('id'));
    }

    public function testNotNullConstraint(): void
    {
        $record       = new NotNullTest();
        $record->name = null;
        $record->type = 1;

        try {
            $record->save();
            $this->fail('The database accepted a record without a name.');
        } catch (Doctrine_Connection_Exception $e) {
            // An omitted column and an explicit NULL can produce different SQLSTATEs.
            $this->assertStringContainsString('name', $e->getMessage());
        }
        $this->assertCount(0, $record->getTable());
    }

    public function testNotNullConstraintOnUpdate(): void
    {
        $record       = new NotNullTest();
        $record->name = 'original';
        $record->save();

        $record->name = null;
        try {
            $record->save();
            $this->fail('The database accepted a null name.');
        } catch (Doctrine_Connection_Exception $e) {
            $this->assertSame(23000, $e->getCode(), $e->getMessage());
        }

        $record->refresh();
        $this->assertSame('original', $record->name);
    }

    public function testGzipType(): void
    {
        Doctrine_TestDatabase::prepareGzipColumn($this->conn->getTable('GzipTest'), 'gzip');
        $gzip       = new GzipTest();
        $gzip->gzip = 'compressed';

        $this->assertEquals('compressed', $gzip->gzip);
        $gzip->save();
        $this->assertEquals('compressed', $gzip->gzip);
        $gzip->refresh();
        $this->assertEquals('compressed', $gzip->gzip);

        $this->connection->clear();
        $gzip = $gzip->getTable()->find($gzip->id);
        self::assertInstanceOf(GzipTest::class, $gzip);
        $this->assertEquals('compressed', $gzip->gzip);

        $gzip->gzip = 'compressed 2';

        $this->assertEquals('compressed 2', $gzip->gzip);
        $gzip->save();
        $this->assertEquals('compressed 2', $gzip->gzip);
        $gzip->refresh();
        $this->assertEquals('compressed 2', $gzip->gzip);
    }

    public function testDefaultValues(): void
    {
        $test = new FieldNameTest;

        $this->assertEquals('some string', $test->someColumn);
        $this->assertEquals('php', $test->someEnum);
        $this->assertEquals(array(), $test->someArray);
        $this->assertTrue(is_object($test->someObject));
        $this->assertEquals(11, $test->someInt);
    }


    public function testToArray(): void
    {
        $query = Doctrine_Query::create()
            ->select('u.id')
            ->from('User u')
            ->orderBy('u.id')
            ->limit(1);
        $user = $query->fetchOne()->toArray();
        $this->assertFalse((bool) $user['name']);

        $user = new User();

        $a = $user->toArray();

        $this->assertTrue(is_array($a));
        $this->assertTrue(array_key_exists('name', $a));


        $this->assertEquals(null, $a['name']);
        $this->assertTrue(array_key_exists('id', $a));
        $this->assertEquals(null, $a['id']);

        $user->name = 'Someone';

        $user->save();

        $a = $user->toArray();

        $this->assertTrue(is_array($a));
        $this->assertTrue(array_key_exists('name', $a));
        $this->assertEquals('Someone', $a['name']);
        $this->assertTrue(array_key_exists('id', $a));
        $this->assertTrue(is_numeric($a['id']));

        $user->refresh();

        $a = $user->toArray();

        $this->assertTrue(is_array($a));
        $this->assertTrue(array_key_exists('name', $a));
        $this->assertEquals('Someone', $a['name']);
        $this->assertTrue(array_key_exists('id', $a));
        $this->assertTrue(is_numeric($a['id']));
        $this->connection->clear();
        $user = $user->getTable()->find($user->id);
        self::assertInstanceOf(User::class, $user);

        $a = $user->toArray();

        $this->assertTrue(is_array($a));
        $this->assertTrue(array_key_exists('name', $a));
        $this->assertEquals('Someone', $a['name']);
        $this->assertTrue(array_key_exists('id', $a));
        $this->assertTrue(is_numeric($a['id']));
    }

    public function testReferences2(): void
    {
        $user                              = new User();
        $user->Phonenumber[0]->phonenumber = '123 123';
        $ref                               = $user->Phonenumber[0]->entity_id;

        $this->assertEquals($ref->getOid(), $user->getOid());
    }

    public function testUpdatingWithNullValue(): void
    {
        $user = $this->connection->getTable('User')->find(5);
        self::assertInstanceOf(User::class, $user);
        $user->name = null;
        $this->assertNull($user->name);

        $user->save();

        $this->assertNull($user->name);

        $this->connection->clear();

        $user = $this->connection->getTable('User')->find(5);
        self::assertInstanceOf(User::class, $user);

        $this->assertNull($user->name);
    }

    public function testSerialize(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        $str   = serialize($user);
        $user2 = unserialize($str);

        $this->assertInstanceOf(User::class, $user2);
        $this->assertEquals($user2->identifier(), $user->identifier());
    }

    public function testCallback(): void
    {
        $user       = new User();
        $user->name = ' zYne ';
        $user->call('trim', 'name');
        $this->assertEquals('zYne', $user->name);
        $user->call('substr', 'name', 0, 1);
        $this->assertEquals('z', $user->name);
    }

    public function testCompositePK(): void
    {
        $record = new EntityReference();
        $this->assertEquals(array('entity1','entity2'), $record->getTable()->getIdentifier());
        $this->assertEquals(Doctrine_Core::IDENTIFIER_COMPOSITE, $record->getTable()->getIdentifierType());
        $this->assertEquals(array('entity1' => null, 'entity2' => null), $record->identifier());
        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $record->state());

        $record->entity1 = 3;
        $record->entity2 = 4;
        $this->assertEquals(4, $record->entity2);
        $this->assertEquals(3, $record->entity1);
        $this->assertEquals(Doctrine_Record::STATE_TDIRTY, $record->state());
        $this->assertEquals(array('entity1' => null, 'entity2' => null), $record->identifier());

        $record->save();
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $record->state());
        $this->assertEquals(4, $record->entity2);
        $this->assertEquals(3, $record->entity1);
        $this->assertEquals(array('entity1' => 3, 'entity2' => 4), $record->identifier());

        $record = $record->getTable()->find($record->identifier());
        self::assertInstanceOf(EntityReference::class, $record);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $record->state());
        $this->assertEquals(4, $record->entity2);
        $this->assertEquals(3, $record->entity1);

        $this->assertEquals(array('entity1' => 3, 'entity2' => 4), $record->identifier());

        $record->entity2 = 5;
        $record->entity1 = 2;
        $this->assertEquals(Doctrine_Record::STATE_DIRTY, $record->state());
        $this->assertEquals(5, $record->entity2);
        $this->assertEquals(2, $record->entity1);
        $this->assertEquals(array('entity1' => 3, 'entity2' => 4), $record->identifier());

        $record->save();
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $record->state());
        $this->assertEquals(5, $record->entity2);
        $this->assertEquals(2, $record->entity1);
        $this->assertEquals(array('entity1' => 2, 'entity2' => 5), $record->identifier());
        $record = $record->getTable()->find($record->identifier());
        self::assertInstanceOf(EntityReference::class, $record);

        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $record->state());
        $this->assertEquals(5, $record->entity2);
        $this->assertEquals(2, $record->entity1);
        $this->assertEquals(array('entity1' => 2, 'entity2' => 5), $record->identifier());

        $record->refresh();
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $record->state());
        $this->assertEquals(5, $record->entity2);
        $this->assertEquals(2, $record->entity1);
        $this->assertEquals(array('entity1' => 2, 'entity2' => 5), $record->identifier());

        $record          = new EntityReference();
        $record->entity2 = 6;
        $record->entity1 = 2;
        $record->save();

        $coll = $this->connection->query('FROM EntityReference');
        $this->assertInstanceOf(EntityReference::class, $coll[0]);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $coll[0]->state());
        $this->assertInstanceOf(EntityReference::class, $coll[1]);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $coll[1]->state());

        $coll = $this->connection->query('FROM EntityReference WHERE EntityReference.entity2 = 5');
        $this->assertCount(1, $coll);
    }

    public function testManyToManyTreeStructure(): void
    {
        $this->conn->clear();
        $task = $this->connection->create('Task');
        self::assertInstanceOf(Task::class, $task);

        $task->name                   = 'Task 1';
        $task->ResourceAlias[0]->name = 'Resource 1';

        $this->connection->flush();

        $this->assertInstanceOf(Resource::class, $task->ResourceAlias[0]);
        $this->assertEquals('Resource 1', $task->ResourceAlias[0]->name);
        $this->assertEquals(array(1), $this->dbh->query('SELECT COUNT(*) FROM assignment')->fetch(PDO::FETCH_NUM));

        $task = new Task();
        $this->assertInstanceOf(Task::class, $task);
        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $task->state());
        $this->assertInstanceOf(Task::class, $task->Subtask[0]);

        //$this->assertEquals($task->Subtask[0]->state(), Doctrine_Record::STATE_TDIRTY);
        $this->assertInstanceOf(Resource::class, $task->ResourceAlias[0]);
        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $task->ResourceAlias[0]->state());

        $task->name                   = 'Task 1';
        $task->ResourceAlias[0]->name = 'Resource 1';
        $task->Subtask[0]->name       = 'Subtask 1';

        $this->assertEquals('Task 1', $task->name);
        $this->assertEquals('Resource 1', $task->ResourceAlias[0]->name);
        $this->assertEquals(1, $task->ResourceAlias->count());
        $this->assertEquals('Subtask 1', $task->Subtask[0]->name);

        $this->connection->flush();

        $task = $task->getTable()->find($task->identifier());
        self::assertInstanceOf(Task::class, $task);

        $this->assertEquals('Task 1', $task->name);
        $this->assertEquals('Resource 1', $task->ResourceAlias[0]->name);
        $this->assertEquals(1, $task->ResourceAlias->count());
        $this->assertEquals('Subtask 1', $task->Subtask[0]->name);
    }


    public function testGet(): void
    {
        $user       = new User();
        $user->name = 'Jack Daniels';
        $this->assertEquals('Jack Daniels', $user->name);
        $this->assertEquals(null, $user->created);
        $this->assertEquals(null, $user->updated);
        $user->save();
        $id   = $user->identifier();
        $user = $user->getTable()->find($id);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('Jack Daniels', $user->name);
        $this->assertEquals(null, $user->created);
        $this->assertEquals(null, $user->updated);
        $this->assertEquals(array(), $user->getTable()->getData());
    }


    public function testUnknownFieldGet(): void
    {
        $user       = new User();
        $user->name = 'Jack Daniels';
        $user->save();

        try {
            $foo = $user->unexistentColumnInThisClass;

            $this->fail();
        } catch (Doctrine_Record_Exception $e) {
            $this->assertInstanceOf(Doctrine_Record_Exception::class, $e);
        }

        $this->expectException(Doctrine_Record_Exception::class);
        $foo = $user->get('unexistentColumnInThisClass');
    }


    public function testNewOperator(): void
    {
        $table = $this->connection->getTable('User');

        $this->assertEquals(array(), $this->connection->getTable('User')->getData());
        $user = new User();
        $this->assertEquals(Doctrine_Lib::getRecordStateAsString($user->state()), Doctrine_Lib::getRecordStateAsString(Doctrine_Record::STATE_TCLEAN));
        $user->name = 'John Locke';

        $this->assertSame('John Locke', $user->name);
        $this->assertTrue($user->state() == Doctrine_Record::STATE_TDIRTY);
        $user->save();
        $this->assertTrue($user->state() == Doctrine_Record::STATE_CLEAN);
        $this->assertSame('John Locke', $user->name);
    }

    public function testTreeStructure(): void
    {
        $this->conn->clear();
        $e = new Element();

        $fk = $e->getTable()->getRelation('Child');
        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $fk);
        $this->assertEquals(Doctrine_Relation::MANY, $fk->getType());
        $this->assertEquals('parent_id', $fk->getForeign());
        $this->assertEquals('id', $fk->getLocal());



        $e->name           = 'parent';
        $e->Child[0]->name = 'child 1';
        $e->Child[1]->name = 'child 2';

        $e->Child[1]->Child[0]->name = "child 1's child 1";
        $e->Child[1]->Child[1]->name = "child 1's child 1";

        $this->assertEquals('parent', $e->name);

        $this->assertEquals('child 1', $e->Child[0]->name);
        $this->assertEquals('child 2', $e->Child[1]->name);
        $this->assertEquals("child 1's child 1", $e->Child[1]->Child[0]->name);
        $this->assertEquals("child 1's child 1", $e->Child[1]->Child[1]->name);



        $this->connection->flush();
        $elements = $this->connection->query('FROM Element');
        $this->assertEquals(5, $elements->count());

        $e = $e->getTable()->find(1);
        self::assertInstanceOf(Element::class, $e);
        $this->assertEquals('parent', $e->name);

        $this->assertEquals('child 1', $e->Child[0]->name);

        $c = $e->getTable()->find(2);
        self::assertInstanceOf(Element::class, $c);
        $this->assertEquals('child 1', $c->name);

        $this->assertEquals(1, $e->Child[0]->parent_id);
        $this->assertEquals($e->Child[0]->Parent->identifier(), $e->identifier());


        $this->assertEquals(1, $e->Child[1]->parent_id);
        $this->assertEquals("child 1's child 1", $e->Child[1]->Child[0]->name);
        $this->assertEquals("child 1's child 1", $e->Child[1]->Child[1]->name);
        $this->assertEquals(3, $e->Child[1]->Child[0]->parent_id);
        $this->assertEquals(3, $e->Child[1]->Child[1]->parent_id);
    }

    public function testUniqueKeyComponent(): void
    {
        $e           = new TestError();
        $e->message  = 'user error';
        $e->file_md5 = md5(0);
        $e->code     = 1;

        // ADDING NEW RECORD
        $this->assertEquals(1, $e->code);
        $this->assertEquals($e->file_md5, md5(0));
        $this->assertEquals('user error', $e->message);

        $e2           = new TestError();
        $e2->message  = 'user error2';
        $e2->file_md5 = md5(1);
        $e2->code     = 2;

        $this->assertEquals(2, $e2->code);
        $this->assertEquals($e2->file_md5, md5(1));
        $this->assertEquals('user error2', $e2->message);


        $fk = $e->getTable()->getRelation('Description');
        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $fk);
        $this->assertEquals('file_md5', $fk->getLocal());
        $this->assertEquals('file_md5', $fk->getForeign());
        $this->assertInstanceOf(Doctrine_Table::class, $fk->getTable());

        $e->Description[0]->description = 'This is the 1st description';
        $e->Description[1]->description = 'This is the 2nd description';
        $this->assertEquals('This is the 1st description', $e->Description[0]->description);
        $this->assertEquals('This is the 2nd description', $e->Description[1]->description);
        $this->assertEquals($e->Description[0]->file_md5, $e->file_md5);
        $this->assertEquals($e->Description[1]->file_md5, $e->file_md5);

        $this->assertEquals(null, $e2->Description[0]->description);
        $this->assertEquals(null, $e2->Description[1]->description);
        $this->assertEquals($e2->Description[0]->file_md5, $e2->file_md5);
        $this->assertEquals($e2->Description[1]->file_md5, $e2->file_md5);

        $e->save();

        $coll = $this->connection->query('FROM TestError');
        $e    = $coll[0];


        $this->assertEquals(1, $e->code);
        $this->assertEquals($e->file_md5, md5(0));
        $this->assertEquals('user error', $e->message);

        $this->assertInstanceOf(Doctrine_Collection::class, $e->Description);
        $this->assertInstanceOf(Description::class, $e->Description[0]);
        $this->assertInstanceOf(Description::class, $e->Description[1]);

        $this->assertEquals('This is the 1st description', $e->Description[0]->description);
        $this->assertEquals('This is the 2nd description', $e->Description[1]->description);

        // UPDATING

        $e->code                        = 2;
        $e->message                     = 'changed message';
        $e->Description[0]->description = '1st changed description';
        $e->Description[1]->description = '2nd changed description';


        $this->assertEquals(2, $e->code);
        $this->assertEquals('changed message', $e->message);
        $this->assertEquals('1st changed description', $e->Description[0]->description);
        $this->assertEquals('2nd changed description', $e->Description[1]->description);

        $e->save();
        $this->assertEquals(2, $e->code);
        $this->assertEquals('changed message', $e->message);
        $this->assertEquals('1st changed description', $e->Description[0]->description);
        $this->assertEquals('2nd changed description', $e->Description[1]->description);
    }

    public function testInsert(): void
    {
        $user       = new User();
        $user->name = 'John Locke';
        $user->save();

        $this->assertTrue(is_numeric($user->id) && $user->id > 0);

        $this->assertTrue($user->getModified() == array());
        $this->assertTrue($user->state() == Doctrine_Record::STATE_CLEAN);

        $user->delete();
        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $user->state());
    }

    public function testUpdate(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        $user->set('name', 'Jack Daniels', true);


        $user->save();
        $user->refresh();

        $this->assertEquals(array(), $user->getModified());
        $this->assertEquals('Jack Daniels', $user->name);
    }

    public function testCopy(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        $new = $user->copy();

        $this->assertInstanceOf(Doctrine_Record::class, $new);
        $this->assertTrue($new->state() == Doctrine_Record::STATE_TDIRTY);

        $new = $user->copy();
        self::assertInstanceOf(User::class, $new);
        $new->save();
        $this->assertEquals($user->name, $new->name);
        $this->assertTrue(is_numeric($new->id) && $new->id > 0);
        $new->refresh();
        $this->assertEquals($user->name, $new->name);
        $this->assertTrue(is_numeric($new->id) && $new->id > 0);
    }

    public function testCopyAndModify(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        $new = $user->copy();

        $this->assertInstanceOf(Doctrine_Record::class, $new);
        $this->assertTrue($new->state() == Doctrine_Record::STATE_TDIRTY);

        $new->loginname = 'jackd';

        $this->assertEquals($user->name, $new->name);
        $this->assertEquals('jackd', $new->loginname);

        $new->save();
        $this->assertTrue(is_numeric($new->id) && $new->id > 0);

        $new->refresh();
        $this->assertEquals($user->name, $new->name);
        $this->assertEquals('jackd', $new->loginname);
    }

    public function testReferences(): void
    {
        $user = $this->connection->getTable('User')->find(5);
        self::assertInstanceOf(User::class, $user);

        $this->assertInstanceOf(Doctrine_Collection::class, $user->Phonenumber);
        $this->assertEquals(3, $user->Phonenumber->count());

        $coll = new Doctrine_Collection('Phonenumber');

        $user->Phonenumber = $coll;
        $this->assertEquals(0, $user->Phonenumber->count());
        $user->save();

        $user->getTable()->clear();

        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);

        $this->assertEquals(0, $user->Phonenumber->count());
        $this->assertEquals('Doctrine_Collection', get_class($user->Phonenumber));

        $user->Phonenumber[0]->phonenumber;
        $this->assertEquals(1, $user->Phonenumber->count());

        // ADDING REFERENCES

        $user->Phonenumber[0]->phonenumber = '123 123';

        $this->assertEquals(1, $user->Phonenumber->count());
        $user->Phonenumber[1]->phonenumber = '123 123';
        $this->assertEquals(2, $user->Phonenumber->count());

        $user->save();


        $this->assertEquals(2, $user->Phonenumber->count());

        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(2, $user->Phonenumber->count());

        $user->Phonenumber[3]->phonenumber = '123 123';
        $user->save();

        $this->assertEquals(3, $user->Phonenumber->count());
        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(3, $user->Phonenumber->count());

        // DELETING REFERENCES

        $user->Phonenumber->delete();

        $this->assertEquals(0, $user->Phonenumber->count());
        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(0, $user->Phonenumber->count());

        // ADDING REFERENCES WITH STRING KEYS

        $user->Phonenumber['home']->phonenumber = '123 123';
        $user->Phonenumber['work']->phonenumber = '444 444';
        $user->save();

        $this->assertEquals(2, $user->Phonenumber->count());
        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(2, $user->Phonenumber->count());

        // REPLACING ONE-TO-MANY REFERENCE
        unset($coll);
        $coll                      = new Doctrine_Collection('Phonenumber');
        $coll[0]->phonenumber      = '123 123';
        $coll['home']->phonenumber = '444 444';
        $coll['work']->phonenumber = '444 444';

        $user->Phonenumber = $coll;
        $user->save();
        $this->assertEquals(3, $user->Phonenumber->count());

        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        //$this->assertEquals($user->Phonenumber->count(), 3);


        // ONE-TO-ONE REFERENCES

        $user->Email->address = 'drinker@drinkmore.info';
        $this->assertInstanceOf(Email::class, $user->Email);
        $this->assertEquals('drinker@drinkmore.info', $user->Email->address);

        $user->save();

        $this->assertInstanceOf(Email::class, $user->Email);
        $this->assertEquals('drinker@drinkmore.info', $user->Email->address);
        $this->assertEquals($user->Email->id, $user->email_id);

        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);

        $this->assertInstanceOf(Email::class, $user->Email);
        $this->assertEquals($user->Email->id, $user->email_id);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $user->Email->state());
        $this->assertEquals('drinker@drinkmore.info', $user->Email->address);
        $id = $user->Email->id;

        // REPLACING ONE-TO-ONE REFERENCES

        $email = $this->connection->create('Email');
        self::assertInstanceOf(Email::class, $email);
        $email->address = 'absolutist@nottodrink.com';
        $user->Email    = $email;

        $this->assertInstanceOf(Email::class, $user->Email);
        $this->assertEquals('absolutist@nottodrink.com', $user->Email->address);
        $user->save();
        unset($user);

        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertInstanceOf(Email::class, $user->Email);
        $this->assertEquals('absolutist@nottodrink.com', $user->Email->address);

        $emails = $this->connection->query("FROM Email WHERE Email.id = $id");
        //$this->assertEquals(count($emails),0);
    }

    public function testDeleteReference(): void
    {
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $int = $user->Phonenumber->delete();

        $this->assertTrue($user->Phonenumber->count() == 0);
    }


    public function testSaveAssociations(): void
    {
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);

        $gf = $this->connection->getTable('Group');

        $this->assertInstanceOf(Doctrine_Collection::class, $user->Group);
        $this->assertEquals(1, $user->Group->count());
        $this->assertEquals(3, $user->Group[0]->id);


        // ADDING ASSOCIATED REFERENCES


        $group1 = $gf->find(1);
        self::assertInstanceOf(Group::class, $group1);
        $group2 = $gf->find(2);
        self::assertInstanceOf(Group::class, $group2);
        $user->Group[1] = $group1;
        $user->Group[2] = $group2;

        $this->assertEquals(3, $user->Group->count());

        $user->save();
        $coll = $user->Group;


        // UNSETTING ASSOCIATED REFERENCES
        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(3, $user->Group->count());
        $this->assertEquals(1, $user->Group[1]->id);
        $this->assertEquals(2, $user->Group[2]->id);

        $user->unlink('Group', array($group1->id, $group2->id), true);
        $this->assertEquals(1, $user->Group->count());

        $user->save();
        unset($user);


        // CHECKING THE PERSISTENCE OF UNSET ASSOCIATED REFERENCES
        $this->connection->clear();
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(1, $user->Group->count());
        $this->assertEquals(3, $user->Group[0]->id);
        $this->assertEquals(3, $gf->findAll()->count());


        // REPLACING OLD ASSOCIATED REFERENCE
        $user->unlink('Group', 3, true);  // you MUST first unlink old relationship
        $user->Group[1] = $group1;
        $user->Group[0] = $group2;
        $user->save();

        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(2, $user->Group->count());
        $this->assertEquals($user->Group[0]->identifier(), $group2->identifier());
        $this->assertEquals($user->Group[1]->identifier(), $group1->identifier());

        $user->unlink('Group', array(), true);
        $user->save();
        $user->free();

        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(0, $user->Group->count());


        // ACCESSING ASSOCIATION OBJECT PROPERTIES

        $user = new User();
        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $user->getTable()->getRelation('Groupuser'));

        $this->assertInstanceOf(Doctrine_Collection::class, $user->Groupuser);
        $this->assertInstanceOf(Groupuser::class, $user->Groupuser[0]);

        $user->name                = 'Jack Daniels';
        $user->Group[0]->name      = 'Group #1';
        $user->Group[1]->name      = 'Group #2';
        $t1                        = time();
        $t2                        = time();
        $user->Groupuser[0]->added = $t1;
        $user->Groupuser[1]->added = $t2;

        $this->assertEquals($user->Groupuser[0]->added, $t1);
        $this->assertEquals($user->Groupuser[1]->added, $t2);

        $user->save();

        $user->refresh();
        $this->assertEquals($user->Groupuser[0]->added, $t1);
        $this->assertEquals($user->Groupuser[1]->added, $t2);
    }


    public function testCount(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);

        $this->assertTrue(is_int($user->count()));
    }

    public function testGetReference(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);

        $this->assertInstanceOf(Doctrine_Record::class, $user->Email);
        $this->assertInstanceOf(Doctrine_Collection::class, $user->Phonenumber);
        $this->assertInstanceOf(Doctrine_Collection::class, $user->Group);

        $this->assertTrue($user->Phonenumber->count() == 1);
    }
    public function testGetIterator(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        $this->assertInstanceOf(ArrayIterator::class, $user->getIterator());
    }

    public function testRefreshRelated(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        $user->Address[0]->address = 'Address #1';
        $user->Address[1]->address = 'Address #2';
        $user->save();
        $this->assertCount(2, $user->Address);
        Doctrine_Query::create()->delete()->from('EntityAddress')->where('user_id = ? AND address_id = ?', array($user->id, $user->Address[1]->id))->execute();
        $user->refreshRelated('Address');
        $this->assertCount(1, $user->Address);
        Doctrine_Query::create()->delete()->from('EntityAddress')->where('user_id = ? AND address_id = ?', array($user->id, $user->Address[0]->id))->execute();
        $user->refreshRelated();
        $this->assertCount(0, $user->Address);
    }

    public function testRefreshDeep(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        $user->Address[0]->address = 'Address #1';
        $user->Address[1]->address = 'Address #2';
        $user->save();
        $this->assertCount(2, $user->Address);

        Doctrine_Query::create()->delete()->from('EntityAddress')->where('user_id = ? AND address_id = ?', array($user->id, $user->Address[1]->id))->execute();
        $user->refresh(true);
        $this->assertCount(1, $user->Address);

        $address = $user->Address[0];
        Doctrine_Query::create()->delete()->from('EntityAddress')->where('user_id = ? AND address_id = ?', array($user->id, $user->Address[0]->id))->execute();
        $user->refresh(true);
        $this->assertCount(0, $user->Address);

        $entity_address             = new EntityAddress();
        $entity_address->user_id    = $user->id;
        $entity_address->address_id = $address->id;
        $entity_address->save();
        $this->assertNotEquals(1, count($user->Address));
        $user->refresh(true);
        $this->assertCount(1, $user->Address);
    }

    public function testAggregateWithCommaGroupBy(): void
    {
        $query = Doctrine_Query::create()->from('EntityAddress e')->groupby('COALESCE(e.user_id, e.address_id)');
        $this->assertEquals('SELECT e.user_id AS e__user_id, e.address_id AS e__address_id FROM entity_address e GROUP BY COALESCE(e.user_id, e.address_id)', $query->getSqlQuery());
    }

    public function testFirstCharUnderscoreInColumnNameAndTableName(): void
    {
        $record               = new UnderscoreColumn();
        $record->_underscore_ = 'test';
        $record->save();

        $this->assertEquals('test', $record->_underscore_);
        $this->assertGreaterThan(0, $record->id);

        $query = new Doctrine_Query();
        $query->from('UnderscoreColumn');

        $result = $query->execute()->getFirst();
        self::assertInstanceOf(UnderscoreColumn::class, $result);
        $this->assertEquals('test', $result->_underscore_);
    }

    public function testRecordReplaceNoException(): void
    {
        $user            = new User();
        $user->name      = 'jon wage';
        $user->loginname = 'jwage';
        $user->replace();
        $this->assertEquals(1, $this->conn->fetchOne("SELECT COUNT(*) FROM entity WHERE loginname = 'jwage'"));
    }

    public function testReplaceReplacesAndNotInsertsNewRecord(): void
    {
        $users = Doctrine_Query::create()->from('User u');
        $count = $users->count();

        $user            = new User();
        $user->name      = 'jon wage2';
        $user->loginname = 'jwage2';
        $user->save();
        $id = $user->id;
        $user->free();
        $count++;

        $users = Doctrine_Query::create()->from('User u')->execute();
        self::assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertEquals($count, $users->count());
        $users->free();

        $user = new User();
        $user->assignIdentifier($id);
        $user->name      = 'jon wage changed';
        $user->loginname = 'jwage2';
        $user->replace();
        $user->free();

        $users = Doctrine_Query::create()->from('User u')->execute();
        self::assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertEquals($count, $users->count());
        $users->free();

        $user = Doctrine_Query::create()->from('User u')->where('u.loginname = ?', 'jwage2')->fetchOne();
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('jon wage changed', $user->name);

        $user->name = 'jon wage changed2';
        $user->replace();
        $this->conn->clear();

        $user = Doctrine_Query::create()->from('User u')->where('u.loginname = ?', 'jwage2')->fetchOne();
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('jon wage changed2', $user->name);
    }

    public function testDeleteReturnBooleanAndThrowsException(): void
    {
        $user            = new User();
        $user->name      = 'jonnnn wage';
        $user->loginname = 'jwage3';
        $user->save();

        $this->assertTrue($user->delete());
        // delete() on transient objects should just be ignored.
        $user->delete();
    }
}
