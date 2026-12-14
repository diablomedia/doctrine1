<?php

#[\PHPUnit\Framework\Attributes\Group('sequence')]
#[\PHPUnit\Framework\Attributes\Group('database')]
final class Doctrine_Sequence_DatabaseTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('CustomSequenceRecord');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testFirstRequestCreatesSequenceAndSubsequentRequestsAdvanceIt(): void
    {
        $sequence = $this->conn->sequence;
        $this->assertSame(1, (int) $sequence->nextId('invoice_numbers'));
        $this->assertSame(1, $sequence->currId('invoice_numbers'));
        $this->assertSame(2, (int) $sequence->nextId('invoice_numbers', false));
        $this->assertSame(2, $sequence->currId('invoice_numbers'));
    }

    public function testMissingSequenceIsNotCreatedWhenOnDemandIsDisabled(): void
    {
        $tables = $this->conn->import->listTables();
        try {
            $this->conn->sequence->nextId('missing_numbers', false);
            $this->fail('The sequence should require explicit creation.');
        } catch (Doctrine_Sequence_Exception $e) {
            $this->assertStringContainsString('missing_numbers', $e->getMessage());
            $this->assertSame($tables, $this->conn->import->listTables());
        }
    }

    public function testInterleavedSequencesKeepIndependentCurrentValues(): void
    {
        $this->conn->export->createSequence('invoices', 100);
        $this->conn->export->createSequence('orders', 500);
        $sequence = $this->conn->sequence;
        $this->assertSame(100, (int) $sequence->nextId('invoices', false));
        $this->assertSame(500, (int) $sequence->nextId('orders', false));
        $this->assertSame(101, (int) $sequence->nextId('invoices', false));
        $this->assertSame(500, $sequence->currId('orders'));
        $this->assertSame(101, $sequence->currId('invoices'));
    }

    public function testSequenceUsesQuotedCustomColumnName(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);
        $this->conn->setAttribute(Doctrine_Core::ATTR_SEQCOL_NAME, 'order');
        $this->conn->export->createSequence('ticket_numbers', 20);
        $this->assertSame(20, (int) $this->conn->sequence->nextId('ticket_numbers', false));
        $this->assertSame(21, (int) $this->conn->sequence->nextId('ticket_numbers', false));
        $this->assertSame(21, $this->conn->sequence->currId('ticket_numbers'));
    }

    public function testRecordUpdatesDoNotConsumeSequenceValues(): void
    {
        $this->conn->export->createSequence('custom_seq', 42);
        $first       = new CustomSequenceRecord();
        $first->name = 'first';
        $first->save();
        $this->assertSame(42, (int) $first->id);
        $first->name = 'updated';
        $first->save();
        $this->assertSame(42, $this->conn->sequence->currId('custom_seq'));

        $second       = new CustomSequenceRecord();
        $second->name = 'second';
        $second->save();
        $this->assertSame(43, (int) $second->id);
        $this->conn->clear();
        $table    = $this->conn->getTable('CustomSequenceRecord');
        $reloaded = $table->find(42);
        self::assertInstanceOf(CustomSequenceRecord::class, $reloaded);
        $this->assertSame('updated', $reloaded->name);
        $reloaded = $table->find(43);
        self::assertInstanceOf(CustomSequenceRecord::class, $reloaded);
        $this->assertSame('second', $reloaded->name);
    }

    public function testRollbackRestoresStoredSequenceValueAndRemovesRecord(): void
    {
        $this->conn->export->createSequence('custom_seq', 50);
        $this->assertSame(50, (int) $this->conn->sequence->nextId('custom_seq'));
        $this->conn->beginTransaction();
        $record       = new CustomSequenceRecord();
        $record->name = 'discarded';
        $record->save();
        $this->assertSame(51, $this->conn->sequence->currId('custom_seq'));
        $this->conn->rollback();
        $this->conn->clear();
        $this->assertSame(50, $this->conn->sequence->currId('custom_seq'));
        $this->assertFalse($record->getTable()->find(51));
    }
}
