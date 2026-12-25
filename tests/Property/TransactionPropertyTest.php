<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class TransactionPropertyTest extends TestCase
{
    use TestTrait;

    private PDO $pdo;
    private Doctrine_Connection $conn;

    protected function setUp(): void
    {
        $this->connect();
    }

    private function connect(): void
    {
        $this->pdo = Doctrine_TestDatabase::connect();
        $this->conn = Doctrine_Manager::connection($this->pdo);
        Doctrine_TestDatabase::prepareTables($this->conn, [Email::class]);
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::getInstance()->closeConnection($this->conn);
    }

    private function isolated(callable $check): Closure
    {
        return function (...$args) use ($check): void {
            // A failing example can leave PDO and Doctrine at different depths.
            // Give Eris a fresh connection before it retries a smaller example.
            if ($this->pdo->inTransaction() || $this->conn->getTransactionLevel() !== 0) {
                Doctrine_Manager::getInstance()->closeConnection($this->conn);
                $this->connect();
            }
            $this->conn->clear();
            $this->conn->exec('DELETE FROM email');
            $check(...$args);
            $this->assertDepth(0);
        };
    }

    private function assertDepth(int $depth, int $internal = 0, string $context = ''): void
    {
        $state = match ($depth) {
            0 => Doctrine_Transaction::STATE_SLEEP,
            1 => Doctrine_Transaction::STATE_ACTIVE,
            default => Doctrine_Transaction::STATE_BUSY,
        };
        self::assertSame($depth, $this->conn->getTransactionLevel(), $context);
        self::assertSame($internal, $this->conn->transaction->getInternalTransactionLevel(), $context);
        self::assertSame($state, $this->conn->transaction->getState(), $context);
        self::assertSame($depth > 0, $this->pdo->inTransaction(), $context);
    }

    private function addresses(): array
    {
        return $this->conn->fetchColumn('SELECT address FROM email ORDER BY id');
    }

    private function insert(string $address): void
    {
        $this->conn->exec('INSERT INTO email (address) VALUES (?)', [$address]);
    }

    private function finish(int $depth, bool $commit): void
    {
        while ($depth > 1) {
            $this->conn->commit();
            $this->assertDepth(--$depth);
        }
        if ($commit) {
            $this->conn->commit();
        } else {
            $this->conn->rollback();
        }
        $this->assertDepth(0);
    }

    public function testNestedTransactionsMatchTheOutermostCommitOrRollback(): void
    {
        $steps = Generators::seq(Generators::elements('begin', 'commit', 'rollback', 'insert', 'save', 'delete'));
        $this->forAll($steps, Generators::bool())->withMaxSize(24)
            ->then($this->isolated(function (array $operations, bool $commit): void {
                $depth = 0;
                $visible = [];
                $original = [];
                $history = json_encode($operations, JSON_THROW_ON_ERROR);
                foreach ($operations as $step => $action) {
                    $context = "Step $step in $history";
                    if ($action === 'begin') {
                        if ($depth === 0) {
                            $original = $visible;
                        }
                        self::assertSame(++$depth, $this->conn->beginTransaction(), $context);
                    } elseif ($action === 'commit' || $action === 'rollback') {
                        if ($depth === 0) {
                            try {
                                $this->conn->$action();
                                self::fail("Accepted $action without a transaction. $context");
                            } catch (Doctrine_Transaction_Exception $error) {
                                self::assertStringContainsString('no active transaction', $error->getMessage(), $context);
                            }
                        } elseif ($action === 'commit') {
                            self::assertTrue($this->conn->commit(), $context);
                            --$depth;
                        } else {
                            // Unnamed nested transactions share a single database transaction.
                            self::assertSame($depth === 1, $this->conn->rollback(), $context);
                            if (--$depth === 0) {
                                $visible = $original;
                            }
                        }
                    } elseif ($action === 'delete') {
                        $this->conn->exec('DELETE FROM email');
                        $visible = [];
                    } else {
                        $address = "row$step@example.com";
                        if ($action === 'save') {
                            $record = new Email();
                            $record->address = $address;
                            $record->save();
                        } else {
                            $this->insert($address);
                        }
                        $visible[] = $address;
                    }
                    $this->assertDepth($depth, 0, $context);
                    self::assertSame($visible, $this->addresses(), $context);
                }

                if ($depth > 0) {
                    $this->finish($depth, $commit);
                    if (!$commit) {
                        $visible = $original;
                    }
                }
                self::assertSame($visible, $this->addresses(), $history);
            }));
    }

    public function testInternalTransactionsLeaveTheCallersWritesUnderItsControl(): void
    {
        $this->forAll(Generators::choose(1, 4), Generators::choose(1, 4), Generators::bool(), Generators::bool())
            ->then($this->isolated(function (int $outer, int $internal, bool $abortInner, bool $abortOuter): void {
                for ($i = 1; $i <= $outer; ++$i) {
                    self::assertSame($i, $this->conn->beginTransaction());
                }
                $this->insert('outer@example.com');
                for ($i = 1; $i <= $internal; ++$i) {
                    self::assertSame($outer + $i, $this->conn->beginInternalTransaction());
                    $this->assertDepth($outer + $i, $i);
                }
                $this->insert('inner@example.com');
                for ($i = $internal; $i > 0; --$i) {
                    if ($abortInner) {
                        self::assertFalse($this->conn->rollback());
                    } else {
                        self::assertTrue($this->conn->commit());
                    }
                    $this->assertDepth($outer + $i - 1, $i - 1);
                }
                $this->finish($outer, !$abortOuter);
                self::assertSame($abortOuter ? [] : ['outer@example.com', 'inner@example.com'], $this->addresses());
            }));
    }

    public function testFailedRecordSaveDoesNotEndTheCallersTransaction(): void
    {
        $this->forAll(DoctrineGenerators::paddedInteger(), Generators::choose(1, 4), Generators::bool())
            ->then($this->isolated(function (string $name, int $depth, bool $commit): void {
                $address = "$name@example.com";
                $this->insert($address);
                for ($i = 0; $i < $depth; ++$i) {
                    $this->conn->beginTransaction();
                }
                $this->insert('before@example.com');
                $duplicate = new Email();
                $duplicate->address = $address;
                try {
                    $duplicate->save();
                    self::fail('Expected the duplicate email address to violate the unique constraint.');
                } catch (Doctrine_Connection_Exception $error) {
                    self::assertSame(23000, $error->getCode(), $error->getMessage());
                }
                $this->assertDepth($depth);
                $this->insert('after@example.com');
                $written = [$address, 'before@example.com', 'after@example.com'];
                self::assertSame($written, $this->addresses());
                $this->finish($depth, $commit);
                self::assertSame($commit ? $written : [$address], $this->addresses());
            }));
    }

    public function testOutermostCommitSnapshotsAllPendingCollections(): void
    {
        $this->forAll(Generators::choose(1, 5), Generators::bool())
            ->then($this->isolated(function (int $count, bool $commit): void {
                $collection = new Doctrine_Collection($this->conn->getTable(Email::class));
                $expected = [];
                for ($i = 0; $i < $count; ++$i) {
                    $address = "item$i@example.com";
                    $expected[] = $address;
                    $collection[$i]->address = $address;
                }
                $this->conn->beginTransaction();
                $this->conn->beginTransaction();
                $collection->save();
                $this->assertDepth(2);
                $this->conn->commit();
                $this->assertDepth(1);
                self::assertSame([], $collection->getSnapshot());
                self::assertCount($count, $collection->getInsertDiff());
                self::assertSame($expected, $this->addresses());

                $this->finish(1, $commit);
                self::assertCount($commit ? $count : 0, $collection->getSnapshot());
                // In 4.x rollback leaves the collection pending until the next commit (#518).
                $this->conn->beginTransaction();
                $this->conn->commit();
                self::assertSame($commit ? $expected : [], $this->addresses());
                self::assertCount($count, $collection->getSnapshot());
                self::assertSame([], $collection->getInsertDiff());
            }));
    }

    public function testSavepointReleaseAndUnsupportedCreationPreserveTheOuterBoundary(): void
    {
        $this->forAll(Generators::choose(1, 4), Generators::bool(), Generators::bool())
            ->then($this->isolated(function (int $count, bool $outer, bool $commit): void {
                $expected = [];
                if ($outer) {
                    $this->conn->beginTransaction();
                    $this->insert('outer@example.com');
                    $expected[] = 'outer@example.com';
                }
                $depth = $outer ? 1 : 0;
                $opened = [];
                for ($i = 0; $i < $count; ++$i) {
                    $name = "checkpoint_$i";
                    if ($this->conn instanceof Doctrine_Connection_Sqlite) {
                        // Doctrine's SQLite driver does not implement named savepoints.
                        try {
                            $this->conn->beginTransaction($name);
                            self::fail('Expected SQLite savepoint creation to fail.');
                        } catch (Doctrine_Transaction_Exception $error) {
                            self::assertStringContainsString('Savepoints not supported', $error->getMessage());
                        }
                        if (!$outer) {
                            // SQLite leaves PDO in a transaction when the first savepoint fails (#519).
                            self::assertSame(0, $this->conn->getTransactionLevel());
                            self::assertTrue($this->pdo->inTransaction());
                            $this->pdo->rollBack();
                        }
                        $this->assertDepth($depth);
                    } else {
                        $this->conn->beginTransaction($name);
                        $opened[] = $name;
                        $this->assertDepth(++$depth);
                        $this->insert("inner$i@example.com");
                        $expected[] = "inner$i@example.com";
                    }
                }
                foreach (array_reverse($opened) as $name) {
                    $this->conn->commit($name);
                    $this->assertDepth(--$depth);
                }
                self::assertSame($expected, $this->addresses());
                if ($outer) {
                    $this->finish(1, $commit);
                    if (!$commit) {
                        $expected = [];
                    }
                }
                $this->conn->beginTransaction();
                $this->insert('temporary@example.com');
                $this->conn->rollback();
                self::assertSame($expected, $this->addresses());
            }));
    }
}
