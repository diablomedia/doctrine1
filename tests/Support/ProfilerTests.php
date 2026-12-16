<?php

trait ProfilerTests
{
    protected Doctrine_Connection_Profiler $profiler;

    protected function setUp(): void
    {
        $this->conn = $this->openProfiledConnection();
        $this->assertSame(Doctrine_TestDatabase::driver(), $this->conn->getDbh()->getAttribute(PDO::ATTR_DRIVER_NAME));
        $this->profiler = new Doctrine_Connection_Profiler();
        $this->conn->setListener($this->profiler);
        $this->conn->exec('CREATE TEMPORARY TABLE test (id INT)');
    }

    private function lastEvent(): Doctrine_Event
    {
        $event = $this->profiler->lastEvent();
        self::assertInstanceOf(Doctrine_Event::class, $event);

        return $event;
    }

    public function testQuery(): void
    {
        $event = $this->lastEvent();
        self::assertSame($event, $this->profiler->get(0));
        self::assertNull($this->profiler->get(1));
        $this->assertEquals('CREATE TEMPORARY TABLE test (id INT)', $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::CONN_EXEC, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));

        $this->assertEquals(1, $this->conn->count());
    }

    public function testPrepareAndExecute(): void
    {
        $stmt = $this->conn->prepare('INSERT INTO test (id) VALUES (?)');
        self::assertInstanceOf(Doctrine_Connection_Statement::class, $stmt);
        $event = $this->lastEvent();

        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::CONN_PREPARE, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));

        $stmt->execute([1]);

        $event = $this->lastEvent();
        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::STMT_EXECUTE, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));

        $this->assertEquals(2, $this->conn->count());
        $this->assertSame(1, $this->conn->fetchOne('SELECT id FROM test'));
    }

    public function testMultiplePrepareAndExecute(): void
    {
        $stmt  = $this->conn->prepare('INSERT INTO test (id) VALUES (?)');
        $event = $this->lastEvent();
        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::CONN_PREPARE, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));

        $stmt2 = $this->conn->prepare('INSERT INTO test (id) VALUES (?)');
        $event = $this->lastEvent();
        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::CONN_PREPARE, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));
        /** TODO: strange errors here
        $stmt->execute(array(1));
        $stmt2->execute(array(1));

        $event = $this->lastEvent();
        $this->assertEquals($event->getQuery(), 'INSERT INTO test (id) VALUES (?)');
        $this->assertTrue($event->hasEnded());
        $this->assertEquals($event->getCode(), Doctrine_Event::EXECUTE);
        $this->assertTrue(is_numeric($event->getElapsedSecs()));

        $this->assertEquals($this->conn->count(), 4);
        */
    }

    public function testExecuteStatementMultipleTimes(): void
    {
        $stmt = $this->conn->prepare('INSERT INTO test (id) VALUES (?)');
        self::assertInstanceOf(Doctrine_Connection_Statement::class, $stmt);
        $stmt->execute([1]);
        $stmt->execute([1]);
        $event = $this->lastEvent();
        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::STMT_EXECUTE, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));

        $event = $this->lastEvent();
        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::STMT_EXECUTE, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));
    }

    public function testTransactionRollback(): void
    {
        $this->conn->beginTransaction();
        $event = $this->lastEvent();
        $this->assertEquals(null, $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::TX_BEGIN, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));

        $this->conn->rollback();

        $event = $this->lastEvent();
        $this->assertEquals(null, $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::TX_ROLLBACK, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));
    }

    public function testTransactionCommit(): void
    {
        $this->conn->beginTransaction();
        $event = $this->lastEvent();
        $this->assertEquals(null, $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::TX_BEGIN, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));

        $this->conn->commit();

        $event = $this->lastEvent();
        $this->assertEquals(null, $event->getQuery());
        $this->assertTrue($event->hasEnded());
        $this->assertEquals(Doctrine_Event::TX_COMMIT, $event->getCode());
        $this->assertTrue(is_numeric($event->getElapsedSecs()));
    }
}
