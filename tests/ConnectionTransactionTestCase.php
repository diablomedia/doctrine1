<?php

#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_ConnectionTransactionTestCase extends Doctrine_UnitTestCase
{
    private Doctrine_Connection_Profiler $events;

    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Phonenumber');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->events = new Doctrine_Connection_Profiler();
        $this->conn->setListener($this->events);
    }

    private function lastEvent(): Doctrine_Event
    {
        $event = $this->events->lastEvent();
        self::assertInstanceOf(Doctrine_Event::class, $event);

        return $event;
    }

    private function commitAndCheckEvents(): void
    {
        $this->conn->commit();
        $this->assertSame(Doctrine_Event::TX_COMMIT, $this->lastEvent()->getCode());
        $this->assertSame(0, $this->conn->getTransactionLevel());
        $this->conn->clear();
    }

    private function insertUsers(array $names): void
    {
        $this->conn->beginTransaction();
        $this->assertSame(Doctrine_Event::TX_BEGIN, $this->lastEvent()->getCode());
        foreach ($names as $name) {
            $user       = new User();
            $user->name = $name;
            $user->save();
            $this->assertTrue($user->exists());
            $this->assertSame(1, $this->conn->getTransactionLevel());
        }
        $this->commitAndCheckEvents();
    }

    public function testInsert(): void
    {
        $this->insertUsers(array('John'));
        $reloaded = $this->conn->getTable('User')->find(1);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertSame('John', $reloaded->name);
    }

    public function testInsertMultiple(): void
    {
        $this->insertUsers(array('John', 'Jane'));
        $this->assertSame(array('John', 'Jane'), $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    public function testGeneratedIdsLinkRecordsInTheSameTransaction(): void
    {
        $this->conn->beginTransaction();
        $user       = new User();
        $user->name = 'John';
        $user->save();
        $this->assertSame((int) $user->id, (int) $this->conn->lastInsertId());

        $phone              = new Phonenumber();
        $phone->entity_id   = $user->id;
        $phone->phonenumber = '123 123';
        $phone->save();
        $this->assertSame(1, $this->conn->getTransactionLevel());
        $this->assertSame(0, $this->conn->transaction->getInternalTransactionLevel());
        $this->commitAndCheckEvents();

        $stored = $phone->getTable()->find($phone->id);
        self::assertInstanceOf(Phonenumber::class, $stored);
        $this->assertSame('123 123', $stored->phonenumber);
        $this->assertSame('John', $stored->User->name);
    }

    public function testRollbackWithoutAnActiveTransactionLeavesConnectionUsable(): void
    {
        try {
            $this->conn->rollback();
            $this->fail('Rollback should require an active transaction.');
        } catch (Doctrine_Transaction_Exception $e) {
            $this->assertSame(0, $this->conn->getTransactionLevel());
            self::assertInstanceOf(PDO::class, $this->dbh);
            $this->assertFalse($this->dbh->inTransaction());
        }

        $this->insertUsers(array('Jane'));
        $this->assertSame(array('Jane'), $this->conn->fetchColumn('SELECT name FROM entity'));
    }

    public function testInternalCommitLeavesOuterTransactionInControl(): void
    {
        $this->conn->beginTransaction();
        $this->conn->beginInternalTransaction();
        $this->assertSame(1, $this->conn->transaction->getInternalTransactionLevel());
        $this->conn->exec('INSERT INTO entity (name) VALUES (?)', array('temporary'));
        $this->conn->commit();

        $this->assertSame(0, $this->conn->transaction->getInternalTransactionLevel());
        $this->assertSame(1, $this->conn->getTransactionLevel());
        self::assertInstanceOf(PDO::class, $this->dbh);
        $this->assertTrue($this->dbh->inTransaction());
        $this->assertSame(array('temporary'), $this->conn->fetchColumn('SELECT name FROM entity'));
        $this->conn->rollback();
        $this->assertSame(array(), $this->conn->fetchColumn('SELECT name FROM entity'));
    }

    public function testUnknownIsolationLevelIsRejected(): void
    {
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->expectExceptionMessage('UNKNOWN');
        $this->conn->transaction->setIsolation('UNKNOWN');
    }

    public function testUpdate(): void
    {
        $this->insertUsers(array('John'));
        $user = $this->conn->getTable('User')->find(1);
        self::assertInstanceOf(User::class, $user);
        $this->conn->beginTransaction();
        $user->name = 'Jane';
        $user->save();
        $this->commitAndCheckEvents();
        $reloaded = $this->conn->getTable('User')->find(1);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertSame('Jane', $reloaded->name);
    }

    public function testUpdateMultiple(): void
    {
        $this->insertUsers(array('John', 'Jane'));
        $users = $this->conn->query('FROM User ORDER BY id');
        $this->conn->beginTransaction();
        $users[0]->name = 'Jack';
        $users[1]->name = 'Jill';
        $users->save();
        $this->commitAndCheckEvents();
        $this->assertSame(array('Jack', 'Jill'), $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    public function testOuterRollbackUndoesWritesAfterNestedCommit(): void
    {
        $this->insertUsers(array('John', 'Jane'));
        $this->conn->beginTransaction();
        $this->conn->exec('UPDATE entity SET name = ? WHERE id = ?', array('Jack', 1));
        $this->conn->beginTransaction();
        $this->conn->exec('DELETE FROM entity WHERE id = ?', array(2));
        $this->conn->commit();

        $this->assertSame(1, $this->conn->getTransactionLevel());
        $this->assertSame(array('Jack'), $this->conn->fetchColumn('SELECT name FROM entity'));
        $this->conn->rollback();
        $this->assertSame(Doctrine_Event::TX_ROLLBACK, $this->lastEvent()->getCode());
        $this->assertSame(0, $this->conn->getTransactionLevel());
        $this->assertSame(array('John', 'Jane'), $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    public function testRollbackAfterDuplicateKeyAllowsAnotherTransaction(): void
    {
        $this->insertUsers(array('John'));
        $this->conn->beginTransaction();
        $this->conn->exec('UPDATE entity SET name = ? WHERE id = ?', array('Jack', 1));
        try {
            $this->conn->exec('INSERT INTO entity (id, name) VALUES (?, ?)', array(1, 'Duplicate'));
            $this->fail('The primary key should reject a duplicate id.');
        } catch (Doctrine_Connection_Exception $error) {
            $this->assertInstanceOf($this->conn::class . '_Exception', $error);
            $this->conn->rollback();
        }

        $this->insertUsers(array('Jane'));
        $this->assertSame(array('John', 'Jane'), $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    public function testDelete(): void
    {
        $this->insertUsers(array('John', 'Jane'));
        $users = $this->conn->query('FROM User');
        $this->conn->beginTransaction();
        $users->delete();
        $this->commitAndCheckEvents();
        $this->assertCount(0, $this->conn->query('FROM User'));
    }
}
