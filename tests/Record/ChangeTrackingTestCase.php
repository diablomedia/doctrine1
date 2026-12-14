<?php

declare(strict_types=1);

#[\PHPUnit\Framework\Attributes\Group('record')]
#[\PHPUnit\Framework\Attributes\Group('database')]
final class Doctrine_Record_ChangeTrackingTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Account', 'BooleanTest', 'DateTest', 'Email', 'Entity', 'Book', 'ColumnAliasTest');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public static function values(): iterable
    {
        yield 'boolean' => array('BooleanTest', 'is_working', true, 1, false);
        yield 'integer' => array('Account', 'amount', 25, '25', 0);
        yield 'calendar date' => array('DateTest', 'date', '2025-04-10', '2025-04-10 00:00:00', '2025-04-11');
        yield 'numeric string' => array('ColumnAliasTest', 'alias1', '025', '025', '25');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('values')]
    public function testOnlyMeaningfulChangesMakeARecordDirty(
        string $model,
        string $field,
        mixed $initial,
        mixed $equivalent,
        mixed $changed
    ): void {
        $record = new $model();
        self::assertInstanceOf(Doctrine_Record::class, $record);
        $record->$field = $initial;
        self::assertSame(Doctrine_Record::STATE_TDIRTY, $record->state());
        $record->save();

        $record->$field = $equivalent;
        self::assertSame(Doctrine_Record::STATE_CLEAN, $record->state());
        self::assertSame(array(), $record->getModified());

        $record->$field = $changed;
        self::assertSame(Doctrine_Record::STATE_DIRTY, $record->state());
        self::assertSame(array($field => $initial), $record->getModified(true));
        self::assertSame(array($field => $changed), $record->getModified());
        $record->save();
        self::assertSame(Doctrine_Record::STATE_CLEAN, $record->state());
        self::assertSame(array(), $record->getModified());
        self::assertSame(array($field => $changed), $record->getLastModified());
    }

    public function testRestoringARecordReplacesTheOriginalInTheIdentityMap(): void
    {
        $table    = $this->conn->getTable('Account');
        $original = $table->create(array('amount' => 20));
        self::assertInstanceOf(Account::class, $original);
        $original->save();
        $original->amount = 25;

        $listener = $this->createMock(Doctrine_Record_Listener::class);
        foreach (array('preSerialize', 'postSerialize', 'preUnserialize', 'postUnserialize') as $event) {
            $listener->expects(self::once())->method($event);
        }
        $table->addRecordListener($listener);
        $restored = unserialize(serialize($original));

        self::assertNotSame($original->getOid(), $restored->getOid());
        self::assertFalse($table->getRepository()->contains($original->getOid()));
        self::assertSame($restored, $table->getRepository()->get($restored->getOid()));
        self::assertSame(array('amount' => 25), $restored->getModified());
        self::assertSame($restored, $table->find($original->id));
    }

    public function testRefreshDiscardsPendingChangesAndRestoresHydrationSetting(): void
    {
        $record = new ColumnAliasTest();
        self::assertFalse($record->refresh());
        $record->alias1 = 'original';
        $record->save();
        $table = $record->getTable();
        $table->setAttribute(Doctrine_Core::ATTR_HYDRATE_OVERWRITE, false);
        $this->conn->execute('UPDATE column_alias_test SET column1 = ? WHERE id = ?', array('persisted', $record->id));
        $record->alias1 = 'local';

        self::assertSame($record, $record->refresh());
        self::assertSame('persisted', $record->alias1);
        self::assertFalse($record->isModified());
        self::assertSame(Doctrine_Record::STATE_CLEAN, $record->state());
        self::assertFalse($table->getAttribute(Doctrine_Core::ATTR_HYDRATE_OVERWRITE));

        $this->conn->execute('DELETE FROM column_alias_test WHERE id = ?', array($record->id));
        $this->expectException(Doctrine_Record_Exception::class);
        $this->expectExceptionMessage('Failed to refresh. Record does not exist.');
        $record->refresh();
    }
}
