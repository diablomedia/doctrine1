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
 * Doctrine_ConnectionTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[Group('core')]
class Doctrine_ConnectionTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity'];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->conn->exec("INSERT INTO entity (id, name) VALUES (1, 'zYne'), (2, 'John')");
    }

    #[\PHPUnit\Framework\Attributes\TestWith([Doctrine_Core::FETCH_COLUMN, true])]
    #[\PHPUnit\Framework\Attributes\TestWith([Doctrine_Core::FETCH_FUNC, true])]
    #[\PHPUnit\Framework\Attributes\TestWith([Doctrine_Core::FETCH_CLASS, true])]
    #[\PHPUnit\Framework\Attributes\TestWith([Doctrine_Core::FETCH_ASSOC, false])]
    public function testSetFetchModeForwardsOnlyTheArgumentsSupportedByTheMode(int $mode, bool $withOptions): void
    {
        $expected = $withOptions ? [$mode, 'value', [42]] : [$mode];
        $driver = $this->createMock(PDOStatement::class);
        $driver->expects(self::once())->method('setFetchMode')->willReturnCallback(
            static function (mixed ...$arguments) use ($expected): bool {
                self::assertSame($expected, $arguments);
                return true;
            },
        );

        $statement = new Doctrine_Connection_Statement($this->conn, $driver);
        self::assertTrue($statement->setFetchMode($mode, 'value', [42]));
    }

    #[Group('database')]
    public function testPortableStatementsConvertEmptyParametersToNull(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_EMPTY_TO_NULL);
        $row = $this->conn->fetchRow('SELECT ? AS empty_value, ? AS zero_value', ['', '0']);
        $this->assertSame(['empty_value' => null, 'zero_value' => '0'], $row);
    }

    #[Group('database')]
    public function testReusingPreparedStatementReplacesNamedParameters(): void
    {
        $stmt = $this->conn->prepare('UPDATE entity SET name = :name WHERE id = :id');
        self::assertInstanceOf(Doctrine_Connection_Statement::class, $stmt);
        $stmt->execute([':name' => "O'Neil", ':id' => 1]);
        $stmt->execute([':id' => 2, ':name' => '007']);
        $this->assertSame(["O'Neil", '007'], $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));

        $stmt->execute([':id' => 1, ':name' => null]);
        $this->assertSame([null, '007'], $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    #[Group('database')]
    public function testNamedParametersPreserveLeadingZeroesAndNulls(): void
    {
        $row = $this->conn->fetchRow(
            'SELECT :number AS number, :code AS code, :missing AS missing',
            [':number' => 7, ':code' => '007', ':missing' => null],
        );

        $this->assertSame(['number' => '7', 'code' => '007', 'missing' => null], $row);
    }

    public function testSqliteBindsIntegersAsTextInExpressionsWithoutColumnAffinity(): void
    {
        self::assertSame(1, $this->conn->fetchOne("SELECT ? = '7'", [7]));
        self::assertSame('text', $this->conn->fetchOne('SELECT typeof(?)', [7]));
    }

    #[Group('database')]
    #[\PHPUnit\Framework\Attributes\TestWith([PDOException::class])]
    #[\PHPUnit\Framework\Attributes\TestWith([Doctrine_Adapter_Exception::class])]
    public function testSuppressedDriverErrorsStillNotifyListeners(string $exceptionClass): void
    {
        $statement = $this->conn->prepare('SELECT 1');
        self::assertInstanceOf(Doctrine_Connection_Statement::class, $statement);
        $this->conn->setAttribute(Doctrine_Core::ATTR_THROW_EXCEPTIONS, false);
        $listener = $this->createMock(Doctrine_EventListener::class);
        foreach (['prePrepare', 'preQuery', 'preExec', 'preStmtExecute'] as $hook) {
            $error = $exceptionClass === PDOException::class ? new PDOException($hook) : new Doctrine_Adapter_Exception($hook);
            $error->errorInfo = ['HY000', 1, $hook];
            $listener->expects(self::once())->method($hook)->willThrowException($error);
        }
        $listener->expects(self::exactly(4))->method('preError');
        $listener->expects(self::exactly(4))->method('postError');
        $this->conn->setListener($listener);

        self::assertNull($this->conn->prepare('SELECT 1'));
        $this->conn->execute('SELECT 1');
        $this->conn->exec('SELECT 1');
        self::assertFalse($statement->execute());
    }

    #[Group('database')]
    public function testFailedStatementIsWrappedByDriver(): void
    {
        $listener = $this->createMock(Doctrine_EventListener::class);
        $listener->expects($this->once())->method('preError')->with(
            $this->callback(static fn(Doctrine_Event $event) => $event->getCode() === Doctrine_Event::CONN_ERROR),
        );
        $this->conn->addListener($listener);

        $this->expectException($this->conn::class . '_Exception');
        $this->conn->exec('DROP TABLE missing_table');
    }

    #[Group('database')]
    public function testQueryFailureIsWrappedByDriver(): void
    {
        $this->expectException($this->conn::class . '_Exception');
        $this->conn->execute('SELECT * FROM missing_table');
    }

    #[Group('database')]
    public function testUnknownModule(): void
    {
        $this->expectException(Doctrine_Connection_Exception::class);
        $this->connection->unknown;
    }

    #[Group('database')]
    public function testGetModule(): void
    {
        $this->assertInstanceOf(Doctrine_Connection_UnitOfWork::class, $this->connection->unitOfWork);
        //$this->assertTrue($this->connection->dataDict instanceof Doctrine_DataDict);
        $this->assertInstanceOf(Doctrine_Expression_Driver::class, $this->connection->expression);
        $this->assertInstanceOf(Doctrine_Transaction::class, $this->connection->transaction);
        $this->assertInstanceOf(Doctrine_Export::class, $this->connection->export);
    }

    #[Group('database')]
    public function testFetchAll(): void
    {
        $a = $this->conn->fetchAll('SELECT id, name FROM entity ORDER BY id');


        $this->assertEquals([
            0 => [
                'id'   => '1',
                'name' => 'zYne',
            ],
            1 => [
                'id'   => '2',
                'name' => 'John',
            ],
        ], $a);
    }

    #[Group('database')]
    public function testFetchOne(): void
    {
        $c = $this->conn->fetchOne('SELECT COUNT(1) FROM entity');

        $this->assertEquals(2, $c);

        $c = $this->conn->fetchOne('SELECT COUNT(1) FROM entity WHERE id = ?', [1]);

        $this->assertEquals(1, $c);
    }


    #[Group('database')]
    public function testFetchColumn(): void
    {
        $a = $this->conn->fetchColumn('SELECT id, name FROM entity ORDER BY id');

        $this->assertEquals([
            0 => '1',
            1 => '2',
        ], $a);

        $a = $this->conn->fetchColumn('SELECT id, name FROM entity WHERE id = ?', [1]);

        $this->assertEquals([
            0 => '1',
        ], $a);
    }

    #[Group('database')]
    public function testFetchArray(): void
    {
        $a = $this->conn->fetchArray('SELECT id, name FROM entity ORDER BY id');

        $this->assertEquals([
            0 => '1',
            1 => 'zYne',
        ], $a);

        $a = $this->conn->fetchArray('SELECT id, name FROM entity WHERE id = ?', [1]);

        $this->assertEquals([
            0 => '1',
            1 => 'zYne',
        ], $a);
    }

    #[Group('database')]
    public function testFetchRow(): void
    {
        $c = $this->conn->fetchRow('SELECT id, name FROM entity ORDER BY id');

        $this->assertEquals([
            'id'   => '1',
            'name' => 'zYne',
        ], $c);

        $c = $this->conn->fetchRow('SELECT id, name FROM entity WHERE id = ?', [1]);

        $this->assertEquals([
            'id'   => '1',
            'name' => 'zYne',
        ], $c);
    }

    #[Group('database')]
    public function testFetchPairs(): void
    {
        $rows = $this->conn->fetchAll('SELECT id, name FROM entity ORDER BY id');
        $this->assertSame([1 => 'zYne', 2 => 'John'], array_column($rows, 'name', 'id'));
    }

    #[Group('database')]
    public function testGetManager(): void
    {
        $this->assertTrue($this->connection->getManager() === $this->manager);
    }

    #[Group('database')]
    public function testDeleteOnTransientRecordIsIgnored(): void
    {
        $user = $this->connection->create('User');
        $this->connection->unitOfWork->delete($user);
        $this->assertFalse($user->exists());
    }

    // Earlier tests can load UserTable before the connection first looks it up.
    #[Group('database')]
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testGetTable(): void
    {
        $table = $this->connection->getTable('Group');
        $this->assertInstanceOf(Doctrine_Table::class, $table);
        try {
            $table = $this->connection->getTable('Unknown');
            $f     = false;
        } catch (Doctrine_Exception $e) {
            $f = true;
        }
        $this->assertTrue($f);

        $table = $this->connection->getTable('User');
        $this->assertInstanceOf(UserTable::class, $table);
    }

    #[Group('database')]
    public function testCreate(): void
    {
        $email = $this->connection->create('Email');
        $this->assertInstanceOf(Email::class, $email);
    }

    #[Group('database')]
    public function testGetDbh(): void
    {
        $this->assertInstanceOf(PDO::class, $this->connection->getDbh());
    }

    #[Group('database')]
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testIsolatedProcessUsesRequestedDatabaseDriver(): void
    {
        $expected = getenv('DOCTRINE_TEST_DRIVER') ?: 'sqlite';
        $this->assertSame($expected, $this->dbh->getAttribute(PDO::ATTR_DRIVER_NAME));
    }

    #[Group('database')]
    public function testCount(): void
    {
        $this->assertTrue(is_int(count($this->connection)));
    }

    #[Group('database')]
    public function testGetIterator(): void
    {
        $this->assertInstanceOf(ArrayIterator::class, $this->connection->getIterator());
    }

    #[Group('database')]
    public function testGetState(): void
    {
        $this->assertEquals(Doctrine_Transaction::STATE_SLEEP, $this->connection->transaction->getState());
        $this->assertEquals('open', Doctrine_Lib::getConnectionStateAsString($this->connection->transaction->getState()));
    }

    #[Group('database')]
    public function testGetTables(): void
    {
        $this->assertTrue(is_array($this->connection->getTables()));
    }

    #[Group('database')]
    public function testRollback(): void
    {
        $this->connection->beginTransaction();
        $this->assertEquals(1, $this->connection->transaction->getTransactionLevel());
        $this->assertEquals(Doctrine_Transaction::STATE_ACTIVE, $this->connection->transaction->getState());
        $this->connection->rollback();
        $this->assertEquals(Doctrine_Transaction::STATE_SLEEP, $this->connection->transaction->getState());
        $this->assertEquals(0, $this->connection->transaction->getTransactionLevel());
    }

    public function testFailedOutermostSavepointRequiresNativeRollbackOnSqlite(): void
    {
        try {
            $this->conn->beginTransaction('checkpoint');
            self::fail('Expected SQLite savepoint creation to fail.');
        } catch (Doctrine_Transaction_Exception $e) {
            self::assertStringContainsString('Savepoints not supported', $e->getMessage());
        }

        self::assertSame(0, $this->conn->getTransactionLevel());
        self::assertInstanceOf(PDO::class, $this->dbh);
        self::assertTrue($this->dbh->inTransaction());
        $this->dbh->rollBack();
        $this->conn->beginTransaction();
        $this->conn->exec('DELETE FROM entity');
        $this->conn->rollback();
        self::assertSame(2, $this->conn->fetchOne('SELECT COUNT(*) FROM entity'));
    }

    public function testFailedInternalSavepointLeavesTheInternalLevelIncremented(): void
    {
        $this->conn->beginTransaction();
        $this->conn->exec('DELETE FROM entity WHERE id = 1');
        try {
            $this->conn->beginInternalTransaction('checkpoint');
            self::fail('Expected SQLite savepoint creation to fail.');
        } catch (Doctrine_Transaction_Exception $e) {
            self::assertStringContainsString('Savepoints not supported', $e->getMessage());
        }

        self::assertSame(1, $this->conn->getTransactionLevel());
        self::assertSame(1, $this->conn->transaction->getInternalTransactionLevel());
        self::assertInstanceOf(PDO::class, $this->dbh);
        self::assertTrue($this->dbh->inTransaction());
        $this->conn->commit();
        self::assertSame([2], $this->conn->fetchColumn('SELECT id FROM entity'));
    }

    #[Group('database')]
    public function testNestedTransactions(): void
    {
        $this->assertEquals(0, $this->connection->transaction->getTransactionLevel());
        $this->connection->beginTransaction();
        $this->assertEquals(1, $this->connection->transaction->getTransactionLevel());
        $this->assertEquals(Doctrine_Transaction::STATE_ACTIVE, $this->connection->transaction->getState());
        $this->connection->beginTransaction();
        $this->assertEquals(Doctrine_Transaction::STATE_BUSY, $this->connection->transaction->getState());
        $this->assertEquals(2, $this->connection->transaction->getTransactionLevel());
        $this->connection->commit();
        $this->assertEquals(Doctrine_Transaction::STATE_ACTIVE, $this->connection->transaction->getState());
        $this->assertEquals(1, $this->connection->transaction->getTransactionLevel());
        $this->connection->commit();
        $this->assertEquals(Doctrine_Transaction::STATE_SLEEP, $this->connection->transaction->getState());
        $this->assertEquals(0, $this->connection->transaction->getTransactionLevel());
    }

    public function testSqliteDsn(): void
    {
        $conn = Doctrine_Manager::connection('sqlite:foo.sq3');

        $conn->connect();

        $expectedPdoClass = class_exists(\Pdo\Sqlite::class) ? \Pdo\Sqlite::class : PDO::class;
        $this->assertTrue($conn->getDbh() instanceof $expectedPdoClass);
        $conn->close();
        unlink('foo.sq3');
    }

    public function testFailedInternalSavepointStillPropagatesTheDriverException(): void
    {
        $this->conn->beginTransaction();
        try {
            $this->expectException(Doctrine_Transaction_Exception::class);
            $this->expectExceptionMessage('Savepoints not supported');
            $this->conn->beginInternalTransaction('checkpoint');
        } finally {
            $this->conn->rollback();
        }
    }
}
