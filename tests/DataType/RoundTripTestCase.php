<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('data_types')]
#[Group('database')]
final class Doctrine_DataType_RoundTripTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('PortableTypeSample');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testJsonObjectPreservesUnicodeAndNestedValueTypes(): void
    {
        $record          = new PortableTypeSample();
        $record->payload = array('label' => '東京 🐬', 'items' => array(0, '0', false, null, array('007')));
        $record->save();
        $this->conn->clear();

        $loaded = $record->getTable()->find($record->id);
        self::assertInstanceOf(PortableTypeSample::class, $loaded);
        $this->assertInstanceOf(stdClass::class, $loaded->payload);
        $this->assertSame('東京 🐬', $loaded->payload->label);
        $this->assertSame(array(0, '0', false, null, array('007')), $loaded->payload->items);
        $this->assertEquals($loaded->payload, unserialize(serialize($loaded))->payload);
    }

    public function testJsonUpdateDistinguishesEmptyListFromNull(): void
    {
        $record          = new PortableTypeSample();
        $record->payload = array('first');
        $record->save();
        $record->payload = array();
        $record->save();
        $record->refresh();
        $this->assertSame(array(), $record->payload);

        $record->payload = null;
        $record->save();
        $record->refresh();
        $this->assertNull($record->payload);
    }

    public function testInvalidUtf8DoesNotReplaceSavedJson(): void
    {
        $record          = new PortableTypeSample();
        $record->payload = array('original');
        $record->save();
        try {
            $record->payload = array("\xff");
            $this->fail('The invalid JSON string should have been rejected.');
        } catch (Doctrine_Record_Exception $e) {
            $this->assertSame(array('original'), $record->payload);
            $this->assertFalse($record->isModified());
        }
        $record->refresh();
        $this->assertSame(array('original'), $record->payload);
    }

    public function testLeapDayAndTimeSurviveArrayHydration(): void
    {
        $record             = new PortableTypeSample();
        $record->event_date = '2024-02-29';
        $record->event_time = '23:59:59';
        $record->event_at   = '2024-02-29 23:59:59';
        $record->save();
        $this->conn->clear();

        $rows = $this->query->from('PortableTypeSample s')->where('s.id = ?', $record->id)->fetchArray();
        $this->assertCount(1, $rows);
        $this->assertSame('2024-02-29', $rows[0]['event_date']);
        $this->assertSame('23:59:59', $rows[0]['event_time']);
        $this->assertSame('2024-02-29 23:59:59', $rows[0]['event_at']);
    }

    public function testSignedIntegerLimitsSurviveSaveAndUpdate(): void
    {
        $record                = new PortableTypeSample();
        $record->small_number  = -32768;
        $record->medium_number = -8388608;
        $record->large_number  = '-9007199254740993';
        $record->save();
        $record->refresh();
        $this->assertSame(-32768, $record->small_number);
        $this->assertSame(-8388608, $record->medium_number);
        $this->assertSame('-9007199254740993', (string) $record->large_number);

        $record->small_number  = 32767;
        $record->medium_number = 8388607;
        $record->large_number  = '9007199254740993';
        $record->save();
        $record->refresh();
        $this->assertSame(32767, $record->small_number);
        $this->assertSame(8388607, $record->medium_number);
        $this->assertSame('9007199254740993', (string) $record->large_number);
    }

    public static function payloadLengths(): iterable
    {
        yield '255 bytes' => array(255);
        yield '256 bytes' => array(256);
        yield '64 KiB' => array(65536);
    }

    #[DataProvider('payloadLengths')]
    public function testExportedTextAndBinaryColumnsPreserveDeclaredPayloadSize(int $length): void
    {
        $this->conn->export->createTable('payload_sample', array(
            'body'       => array('type' => 'clob', 'length' => $length),
            'bytes_data' => array('type' => 'blob', 'length' => $length),
        ));
        $text   = str_repeat('x', $length - 4) . '🐬';
        $binary = "\0\xff" . str_repeat('x', $length - 3) . "\0";
        $this->conn->execute('INSERT INTO payload_sample (body, bytes_data) VALUES (?, ?)', array($text, $binary));
        $this->assertSame(array($text, $binary), $this->conn->fetchArray('SELECT body, bytes_data FROM payload_sample'));
    }
}

/**
 * @property int|string|null $id
 * @property string|null $event_at
 * @property string|null $event_date
 * @property string|null $event_time
 * @property int|string|null $large_number
 * @property int|string|null $medium_number
 * @property mixed $payload
 * @property int|string|null $small_number
 */
class PortableTypeSample extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('payload', 'json');
        $this->hasColumn('event_date', 'date');
        $this->hasColumn('event_time', 'time');
        $this->hasColumn('event_at', 'timestamp');
        $this->hasColumn('small_number', 'integer', 2);
        $this->hasColumn('medium_number', 'integer', 3);
        $this->hasColumn('large_number', 'integer', 8);
    }
}
