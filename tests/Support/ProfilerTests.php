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

    public function testQuery(): void
    {
        $this->assertEquals('CREATE TEMPORARY TABLE test (id INT)', $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::CONN_EXEC, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));

        $this->assertEquals(1, $this->conn->count());
    }

    public function testPrepareAndExecute(): void
    {
        $stmt  = $this->conn->prepare('INSERT INTO test (id) VALUES (?)');
        $event = $this->profiler->lastEvent();

        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $event->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::CONN_PREPARE, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));

        $stmt->execute(array(1));

        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::STMT_EXECUTE, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));

        $this->assertEquals(2, $this->conn->count());
        $this->assertSame(1, $this->conn->fetchOne('SELECT id FROM test'));
    }

    public function testMultiplePrepareAndExecute(): void
    {
        $stmt = $this->conn->prepare('INSERT INTO test (id) VALUES (?)');
        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::CONN_PREPARE, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));

        $stmt2 = $this->conn->prepare('INSERT INTO test (id) VALUES (?)');
        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::CONN_PREPARE, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));
        /** TODO: strange errors here
        $stmt->execute(array(1));
        $stmt2->execute(array(1));

        $this->assertEquals($this->profiler->lastEvent()->getQuery(), 'INSERT INTO test (id) VALUES (?)');
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals($this->profiler->lastEvent()->getCode(), Doctrine_Event::EXECUTE);
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));

        $this->assertEquals($this->conn->count(), 4);
        */
    }

    public function testExecuteStatementMultipleTimes(): void
    {
        $stmt = $this->conn->prepare('INSERT INTO test (id) VALUES (?)');
        $stmt->execute(array(1));
        $stmt->execute(array(1));
        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::STMT_EXECUTE, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));

        $this->assertEquals('INSERT INTO test (id) VALUES (?)', $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::STMT_EXECUTE, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));
    }

    public function testTransactionRollback(): void
    {
        $this->conn->beginTransaction();
        $this->assertEquals(null, $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::TX_BEGIN, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));

        $this->conn->rollback();

        $this->assertEquals(null, $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::TX_ROLLBACK, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));
    }

    public function testTransactionCommit(): void
    {
        $this->conn->beginTransaction();
        $this->assertEquals(null, $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::TX_BEGIN, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));

        try {
            $this->conn->commit();
        } catch (Doctrine_Db_Exception $e) {
            $this->fail($e->__toString());
            $this->conn->rollback();
        }

        $this->assertEquals(null, $this->profiler->lastEvent()->getQuery());
        $this->assertTrue($this->profiler->lastEvent()->hasEnded());
        $this->assertEquals(Doctrine_Event::TX_COMMIT, $this->profiler->lastEvent()->getCode());
        $this->assertTrue(is_numeric($this->profiler->lastEvent()->getElapsedSecs()));
    }
}
