<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class RecordLifecycleTest extends RecordPropertyTestBase
{
    public function testSaveHooksRunOncePerOperationAndOnlyDirtySavesFireUpdateHooks(): void
    {
        $this->forAll(Generators::seq(Generators::elements(0, 1, 2)))->withMaxSize(12)
            ->then(function (array $values): void {
                $this->withNewRecord(function (SerializeTest $record) use ($values): void {
                    $calls = [];
                    $listener = new PropertyRecordListener(
                        static function (string $hook, Doctrine_Event $event) use (&$calls, $record): void {
                            self::assertSame($record, $event->getInvoker());
                            $calls[] = $hook;
                        },
                    );
                    $this->table->setRecordListener($listener);
                    $record->integertest = 0;
                    $record->save();
                    $expected = ['preSave', 'preInsert', 'postInsert', 'postSave'];
                    $previous = 0;
                    foreach ($values as $value) {
                        $record->integertest = $value;
                        $record->save();
                        $expected[] = 'preSave';
                        if ($previous !== $value) {
                            $expected[] = 'preUpdate';
                            $expected[] = 'postUpdate';
                        }
                        $expected[] = 'postSave';
                        $previous = $value;
                    }
                    $record->delete();
                    $expected[] = 'preDelete';
                    $expected[] = 'postDelete';
                    self::assertSame($expected, $calls, json_encode($values, JSON_THROW_ON_ERROR));
                });
            });
    }

    public function testRecordLifecycleMatchesSavedAndPendingValues(): void
    {
        $this->forAll(DoctrineGenerators::recordOperations())->withMaxSize(28)
            ->then(function (array $operations): void {
                $this->withNewRecord(function (SerializeTest $record) use ($operations): void {
                    $this->checkRecordHistory($record, $operations);
                });
            });
    }

    private function checkRecordHistory(SerializeTest $record, array $operations): void
    {
        $saved = ['integertest' => 0, 'booltest' => false, 'stringtest' => null];
        $record->fromArray($saved);
        $record->save();
        $id      = (int) $record->id;
        $current = $saved;
        $pending = [];

        $history = json_encode($operations, JSON_THROW_ON_ERROR);
        foreach ($operations as $step => $operation) {
            $context = "Step $step in $history";
            if (is_array($operation)) {
                $record->fromArray($operation);
                foreach ($operation as $field => $value) {
                    // A field stays dirty until save or refresh, even when set back.
                    if ($current[$field] !== $value) {
                        $pending[$field] = $value;
                        $current[$field] = $value;
                    }
                }
            } elseif ($operation === 'save') {
                $record->save();
                $saved   = $current;
                $pending = [];
            } elseif ($operation === 'serialize') {
                $restored = unserialize(serialize($record));
                self::assertInstanceOf(SerializeTest::class, $restored, $context);
                self::assertNotSame($record->getOid(), $restored->getOid(), $context);
                $record = $restored;
            } else {
                if ($operation === 'reload') {
                    $this->table->clear();
                    $loaded = $this->table->find($id);
                    self::assertInstanceOf(SerializeTest::class, $loaded, $context);
                    self::assertNotSame($record, $loaded, $context);
                    $record = $loaded;
                } else {
                    self::assertSame('refresh', $operation, $context);
                    self::assertSame($record, $record->refresh(), $context);
                }
                $current = $saved;
                $pending = [];
            }

            self::assertSame($id, (int) $record->id, $context);
            self::assertTrue($record->exists(), $context);
            $state = $pending === [] ? Doctrine_Record::STATE_CLEAN : Doctrine_Record::STATE_DIRTY;
            self::assertSame($state, $record->state(), $context);
            self::assertSame($pending !== [], $record->isModified(), $context);
            self::assertSame($pending, $record->getModified(), $context);

            // Array hydration bypasses the identity map, exposing accidental writes.
            $row = $this->table->find($id, Doctrine_Core::HYDRATE_ARRAY);
            self::assertIsArray($row, $context);
            foreach ($current as $field => $value) {
                self::assertSame($value, $record->get($field), "$context ($field)");
                self::assertSame($saved[$field], $row[$field], "$context (stored $field)");
            }
        }
    }

    public function testRestoredDirtyRecordRetainsItsChangesAndReplacesTheOriginal(): void
    {
        $this->forAll(Generators::nat(), Generators::pos(), Generators::bool())
            ->then(function (int $initial, int $delta, bool $flag): void {
                $this->withNewRecord(function (SerializeTest $record) use ($initial, $delta, $flag): void {
                    $before = ['integertest' => $initial, 'booltest' => $flag];
                    $after  = ['integertest' => $initial + $delta, 'booltest' => ! $flag];
                    $record->fromArray($before);
                    $record->save();
                    $record->merge($after);
                    $restored = unserialize(serialize($record));
                    self::assertInstanceOf(SerializeTest::class, $restored);
                    $repository = $this->table->getRepository();
                    self::assertFalse($repository->contains($record->getOid()));
                    self::assertSame($restored, $repository->get($restored->getOid()));
                    self::assertSame($before, $restored->getModified(true));
                    self::assertSame($after, $restored->getModified());

                    $restored->save();
                    self::assertSame($before, $restored->getLastModified(true));
                    self::assertSame($after, $restored->getLastModified());
                    self::assertSame($restored, $this->table->find($record->id));
                    self::assertSame($after['integertest'], $restored->integertest);
                    self::assertSame($after['booltest'], $restored->booltest);
                });
            });
    }

    public function testSavingOneFieldPreservesExternalChangesToOtherFields(): void
    {
        $this->forAll(Generators::nat(), Generators::pos(), Generators::bool())
            ->then(function (int $initial, int $delta, bool $flag): void {
                $this->withNewRecord(function (SerializeTest $record) use ($initial, $delta, $flag): void {
                    $record->integertest = $initial;
                    $record->booltest    = $flag;
                    $record->save();

                    $updated = $initial + $delta;
                    $this->table->getConnection()->update($this->table, ['integertest' => $updated], $record->identifier());
                    $record->integertest = (string) $initial;
                    $record->booltest    = ! $flag;
                    self::assertSame(['booltest' => ! $flag], $record->getModified());
                    $record->save();
                    $record->refresh();
                    self::assertSame($updated, $record->integertest);
                    self::assertSame(! $flag, $record->booltest);
                });
            });
    }

    public function testSavingAndDeletingACopyLeavesTheOriginalIntact(): void
    {
        $this->forAll(Generators::nat(), DoctrineGenerators::paddedInteger())
            ->then(function (int $number, string $label): void {
                $this->withNewRecord(function (SerializeTest $record) use ($number, $label): void {
                    $record->integertest = $number;
                    $record->stringtest  = $label;
                    $record->save();
                    $copy = $record->copy();
                    self::assertFalse($copy->exists());
                    self::assertNull($copy->id);
                    self::assertSame($label, $copy->stringtest);
                    $copy->integertest = $number + 1;
                    $copy->save();
                    $copyId = $copy->id;
                    self::assertNotSame((int) $record->id, (int) $copyId);
                    self::assertSame(2, $this->table->count());
                    $copy->refresh();
                    self::assertSame($number + 1, $copy->integertest);
                    self::assertSame($label, $copy->stringtest);

                    $copy->delete();
                    self::assertFalse($copy->exists());
                    self::assertFalse($this->table->find($copyId));
                    self::assertSame(1, $this->table->count());
                    $record->refresh();
                    self::assertSame($number, $record->integertest);
                    self::assertSame($label, $record->stringtest);
                });
            });
    }
}
