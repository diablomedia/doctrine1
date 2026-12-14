<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../models/SerializeTest.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
final class RecordTest extends TestCase
{
    use TestTrait;

    private Doctrine_Table $table;

    protected function setUp(): void
    {
        $connection = Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
        Doctrine_TestDatabase::prepareTables($connection, array());
        $this->table = $connection->getTable(SerializeTest::class);
        $this->table->setColumn('payload', 'json');
        $this->table->export();
        Doctrine_TestDatabase::prepareGzipColumn($this->table, 'gziptest');
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::getInstance()->closeConnection($this->table->getConnection());
    }

    public function testJsonObjectsAndListsSurvivePersistenceAndRecordSerialization(): void
    {
        $this->forAll(
            Generators::string(),
            Generators::seq(Generators::elements(null, false, true, 0, '0', 'é', '東京'))
        )->then(function (string $label, array $items): void {
            $payload = array('label' => $label, 'items' => $items);
            $record  = $this->table->create(array('payload' => $payload, 'gziptest' => $label));
            self::assertInstanceOf(SerializeTest::class, $record);
            $record->save();
            $this->table->clear();

            $loaded   = $this->table->find($record->id);
            $restored = unserialize(serialize($loaded));
            foreach (array($record, $loaded, $restored) as $version) {
                self::assertInstanceOf(stdClass::class, $version->payload);
                // JSON objects have no member order. Keep list order and scalar types strict.
                $actual = (array) $version->payload;
                ksort($actual);
                self::assertSame(array('items' => $items, 'label' => $label), $actual);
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

                    $record = $this->table->create(array('payload' => array($label)));
                    self::assertInstanceOf(SerializeTest::class, $record);
                    try {
                        $record->payload = array($label . chr($continuationByte));
                        self::fail('Expected the JSON column to reject an unpaired UTF-8 continuation byte.');
                    } catch (Doctrine_Record_Exception) {
                        self::assertSame(array($label), $record->payload);
                    }
                }
            );
    }

    public function testSaveAndReloadPreservesTypedValues(): void
    {
        $this->forAll(
            Generators::bool(),
            Generators::choose(0, 100000),
            Generators::string(),
            Generators::seq(Generators::elements(null, false, true, 0, '0', '', 'é', '東京'))
        )->then(function (bool $flag, int $number, string $text, array $values): void {
            $fields = array(
                'booltest'    => $flag,
                'integertest' => $number,
                'stringtest'  => $text,
                'arraytest'   => array('items' => $values, 'label' => $text),
                'gziptest'    => implode("\0", $values),
            );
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
                $record = $this->table->create(array('integertest' => $initial, 'booltest' => $flag));
                self::assertInstanceOf(SerializeTest::class, $record);
                $record->save();
                $record->integertest = (string) $initial;
                $record->booltest    = (int) $flag;
                self::assertFalse($record->isModified());

                $updated             = $initial + $increase;
                $record->integertest = $updated;
                self::assertSame(array('integertest' => $initial), $record->getModified(true));
                self::assertSame(array('integertest' => $updated), $record->getModified());

                $record->save();
                self::assertFalse($record->isModified());
                self::assertSame(array('integertest' => $initial), $record->getLastModified(true));
                self::assertSame(array('integertest' => $updated), $record->getLastModified());
                $this->table->clear();
                $reloaded = $this->table->find($record->id);
                self::assertInstanceOf(SerializeTest::class, $reloaded);
                self::assertSame($updated, $reloaded->integertest);
            });
    }
}
