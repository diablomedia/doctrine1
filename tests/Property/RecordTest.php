<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class RecordTest extends RecordPropertyTestBase
{
    public function testEquivalentNumbersStayCleanButStringFormattingMatters(): void
    {
        $this->forAll(DoctrineGenerators::paddedInteger())->then(function (string $digits): void {
            $this->withNewRecord(static function (SerializeTest $record) use ($digits): void {
                $number              = (int) $digits;
                $record->integertest = $number;
                $record->stringtest  = (string) $number;
                $record->save();

                $record->integertest = $digits;
                self::assertSame($number, $record->integertest);
                self::assertFalse($record->isModified());

                $record->stringtest = $digits;
                self::assertSame(['stringtest' => (string) $number], $record->getModified(true));
                self::assertSame(['stringtest' => $digits], $record->getModified());
            });
        });
    }

    public function testDecimalFormattingDoesNotHideChangesInTheThirdDecimalPlace(): void
    {
        $this->forAll(DoctrineGenerators::decimal())->then(function (string $value): void {
            $this->withNewRecord(static function (SerializeTest $record) use ($value): void {
                $record->set('amount', $value);
                $record->save();
                $record->set('amount', '0' . $value . '0');
                self::assertFalse($record->isModified());

                $changed = number_format((float) $value + 0.001, 3, '.', '');
                $record->set('amount', $changed);
                self::assertSame(['amount' => $value], $record->getModified(true));
                self::assertSame(['amount' => $changed], $record->getModified());
            });
        });
    }

    public function testBooleanColumnsDistinguishNullFromBothBooleanValues(): void
    {
        $this->forAll(Generators::bool())->then(function (bool $flag): void {
            $this->withNewRecord(static function (SerializeTest $record) use ($flag): void {
                $record->booltest = $flag;
                $record->save();
                $record->set('booltest', (string) (int) $flag);
                self::assertFalse($record->isModified());

                $record->booltest = null;
                self::assertSame(['booltest' => $flag], $record->getModified(true));
                self::assertSame(['booltest' => null], $record->getModified());
                $record->save();
                $record->refresh();
                self::assertNull($record->booltest);
                $record->booltest = $flag;
                self::assertTrue($record->isModified());
            });
        });
    }

    public function testOnlyTheFirstSaveAssignsAnIdentity(): void
    {
        $this->forAll(Generators::nat(), Generators::bool())->then(function (int $number, bool $flag): void {
            $this->withNewRecord(static function (SerializeTest $record) use ($number, $flag): void {
                self::assertSame(Doctrine_Record::STATE_TCLEAN, $record->state());
                $record->integertest = $number;
                $record->booltest    = $flag;
                self::assertSame(Doctrine_Record::STATE_TDIRTY, $record->state());
                self::assertFalse($record->exists());
                $record->save();
                $id = $record->id;
                self::assertNotNull($id);
                self::assertTrue($record->exists());
                self::assertSame(Doctrine_Record::STATE_CLEAN, $record->state());

                $record->save();
                self::assertSame($id, $record->id);
                self::assertSame([], $record->getModified());
                self::assertSame(1, $record->getTable()->count());
            });
        });
    }

    public function testRefreshDiscardsUnsavedEditsAndRestoresCleanState(): void
    {
        $this->forAll(Generators::nat(), Generators::pos(), Generators::bool())
            ->then(function (int $number, int $delta, bool $flag): void {
                $this->withNewRecord(static function (SerializeTest $record) use ($number, $delta, $flag): void {
                    $record->integertest = $number;
                    $record->booltest    = $flag;
                    $record->save();
                    $record->integertest = $number + $delta;
                    $record->booltest    = ! $flag;
                    self::assertSame(Doctrine_Record::STATE_DIRTY, $record->state());
                    self::assertSame(['integertest' => $number, 'booltest' => $flag], $record->getModified(true));

                    $record->refresh();
                    self::assertSame($number, $record->integertest);
                    self::assertSame($flag, $record->booltest);
                    self::assertSame(Doctrine_Record::STATE_CLEAN, $record->state());
                    self::assertSame([], $record->getModified());
                });
            });
    }

    public function testJsonObjectsAndListsSurvivePersistenceAndRecordSerialization(): void
    {
        $this->forAll(
            Generators::string(),
            Generators::seq(Generators::elements(null, false, true, 0, '0', 'é', '東京')),
        )->then(function (string $label, array $items): void {
            $payload = ['label' => $label, 'items' => $items];
            $record  = $this->table->create(['payload' => $payload, 'gziptest' => $label]);
            self::assertInstanceOf(SerializeTest::class, $record);
            $record->save();
            $this->table->clear();

            $loaded   = $this->table->find($record->id);
            $restored = unserialize(serialize($loaded));
            foreach ([$record, $loaded, $restored] as $version) {
                self::assertInstanceOf(stdClass::class, $version->payload);
                // JSON objects have no member order. Keep list order and scalar types strict.
                $actual = (array) $version->payload;
                ksort($actual);
                self::assertSame(['items' => $items, 'label' => $label], $actual);
                self::assertSame($label, $version->gziptest);
            }
        });
    }

    public function testInvalidUtf8InJsonLeavesThePreviousValueIntact(): void
    {
        $this->forAll(Generators::string(), Generators::choose(128, 191))
            ->then(
                function (string $label, int $continuationByte): void {
                    if ($continuationByte < 128 || $continuationByte > 191) {
                        self::fail('Expected a UTF-8 continuation byte.');
                    }

                    $record = $this->table->create(['payload' => [$label]]);
                    self::assertInstanceOf(SerializeTest::class, $record);
                    try {
                        $record->payload = [$label . chr($continuationByte)];
                        self::fail('Expected the JSON column to reject an unpaired UTF-8 continuation byte.');
                    } catch (Doctrine_Record_Exception) {
                        self::assertSame([$label], $record->payload);
                    }
                },
            );
    }

    public function testSaveAndReloadPreservesTypedValues(): void
    {
        $this->forAll(
            Generators::bool(),
            Generators::choose(0, 100000),
            Generators::string(),
            Generators::seq(Generators::elements(null, false, true, 0, '0', '', 'é', '東京')),
        )->then(function (bool $flag, int $number, string $text, array $values): void {
            $fields = [
                'booltest'    => $flag,
                'integertest' => $number,
                'stringtest'  => $text,
                'arraytest'   => ['items' => $values, 'label' => $text],
                'gziptest'    => implode("\0", $values),
            ];
            $record = $this->table->create($fields);
            self::assertInstanceOf(SerializeTest::class, $record);
            $record->save();
            $this->table->clear();

            $loaded = $this->table->find($record->id);
            self::assertInstanceOf(SerializeTest::class, $loaded);
            foreach ($fields as $name => $value) {
                self::assertSame($value, $loaded->get($name), $name);
            }
        });
    }

    public function testEquivalentAssignmentsStayCleanAndChangesAreTrackedAcrossSave(): void
    {
        $this->forAll(Generators::nat(), Generators::pos(), Generators::bool())
            ->then(function (int $initial, int $increase, bool $flag): void {
                $record = $this->table->create(['integertest' => $initial, 'booltest' => $flag]);
                self::assertInstanceOf(SerializeTest::class, $record);
                $record->save();
                $record->integertest = (string) $initial;
                $record->booltest    = (int) $flag;
                self::assertFalse($record->isModified());

                $updated             = $initial + $increase;
                $record->integertest = $updated;
                self::assertSame(['integertest' => $initial], $record->getModified(true));
                self::assertSame(['integertest' => $updated], $record->getModified());

                $record->save();
                self::assertFalse($record->isModified());
                self::assertSame(['integertest' => $initial], $record->getLastModified(true));
                self::assertSame(['integertest' => $updated], $record->getLastModified());
                $this->table->clear();
                $reloaded = $this->table->find($record->id);
                self::assertInstanceOf(SerializeTest::class, $reloaded);
                self::assertSame($updated, $reloaded->integertest);
            });
    }
}
