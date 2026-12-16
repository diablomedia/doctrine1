<?php

#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_ConfigurableTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void {}

    public function prepareData(): void {}

    public function testGetIndexNameFormatAttribute(): void
    {
        // default index name format is %_idx
        $this->assertEquals('%s_idx', $this->manager->getAttribute(Doctrine_Core::ATTR_IDXNAME_FORMAT));
    }

    public function testGetSequenceNameFormatAttribute(): void
    {
        // default sequence name format is %_seq
        $this->assertEquals('%s_seq', $this->manager->getAttribute(Doctrine_Core::ATTR_SEQNAME_FORMAT));
    }

    public function testSetIndexNameFormatAttribute(): void
    {
        $original = $this->manager->getAttribute(Doctrine_Core::ATTR_IDXNAME_FORMAT);
        $this->manager->setAttribute(Doctrine_Core::ATTR_IDXNAME_FORMAT, '%_index');

        $this->assertEquals('%_index', $this->manager->getAttribute(Doctrine_Core::ATTR_IDXNAME_FORMAT));
        $this->manager->setAttribute(Doctrine_Core::ATTR_IDXNAME_FORMAT, $original);
    }

    public function testSetSequenceNameFormatAttribute(): void
    {
        $original = $this->manager->getAttribute(Doctrine_Core::ATTR_SEQNAME_FORMAT);
        $this->manager->setAttribute(Doctrine_Core::ATTR_SEQNAME_FORMAT, '%_sequence');

        $this->assertEquals('%_sequence', $this->manager->getAttribute(Doctrine_Core::ATTR_SEQNAME_FORMAT));
        $this->manager->setAttribute(Doctrine_Core::ATTR_SEQNAME_FORMAT, $original);
    }

    public function testExceptionIsThrownWhenSettingIndexNameFormatAttributeAtTableLevel(): void
    {
        $this->expectException(Doctrine_Exception::class);
        $this->connection->getTable('Entity')->setAttribute(Doctrine_Core::ATTR_IDXNAME_FORMAT, '%s_idx');
    }

    public function testExceptionIsThrownWhenSettingSequenceNameFormatAttributeAtTableLevel(): void
    {
        $this->expectException(Doctrine_Exception::class);
        $this->connection->getTable('Entity')->setAttribute(Doctrine_Core::ATTR_SEQNAME_FORMAT, '%s_seq');
    }

    public function testFieldCaseAcceptsNumericStringsWithoutConvertingThem(): void
    {
        $original = $this->connection->getAttribute(Doctrine_Core::ATTR_FIELD_CASE);
        try {
            $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, '1');
            self::assertSame('1', $this->connection->getAttribute(Doctrine_Core::ATTR_FIELD_CASE));
        } finally {
            $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, $original);
        }
    }

    public function testSettingFieldCaseIsSuccesfulWithZero(): void
    {
        $original = $this->connection->getAttribute(Doctrine_Core::ATTR_FIELD_CASE);
        $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, 0);
        $this->assertSame(0, $this->connection->getAttribute(Doctrine_Core::ATTR_FIELD_CASE));
        $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, $original);
    }

    public function testSettingFieldCaseIsSuccesfulWithCaseConstants(): void
    {
        $original = $this->connection->getAttribute(Doctrine_Core::ATTR_FIELD_CASE);
        $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, CASE_LOWER);
        $this->assertSame(CASE_LOWER, $this->connection->getAttribute(Doctrine_Core::ATTR_FIELD_CASE));
        $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, $original);
    }

    public function testSettingFieldCaseIsSuccesfulWithCaseConstants2(): void
    {
        $original = $this->connection->getAttribute(Doctrine_Core::ATTR_FIELD_CASE);
        $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, CASE_UPPER);
        $this->assertSame(CASE_UPPER, $this->connection->getAttribute(Doctrine_Core::ATTR_FIELD_CASE));
        $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, $original);
    }

    public function testExceptionIsThrownWhenSettingFieldCaseToNotZeroOneOrTwo(): void
    {
        $this->expectException(Doctrine_Exception::class);
        $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, -1);
    }

    public function testExceptionIsThrownWhenSettingFieldCaseToNotZeroOneOrTwo2(): void
    {
        $this->expectException(Doctrine_Exception::class);
        $this->connection->setAttribute(Doctrine_Core::ATTR_FIELD_CASE, 5);
    }

    public function testDefaultQuoteIdentifierAttributeValueIsFalse(): void
    {
        $this->assertEquals(false, $this->manager->getAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER));
    }

    public function testQuoteIdentifierAttributeAcceptsBooleans(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $this->assertEquals(true, $this->manager->getAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER));
        $this->manager->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
    }

    public function testDefaultSequenceColumnNameAttributeValueIsId(): void
    {
        $this->assertEquals('id', $this->manager->getAttribute(Doctrine_Core::ATTR_SEQCOL_NAME));
    }

    public function testSequenceColumnNameAttributeAcceptsStrings(): void
    {
        $original = $this->manager->getAttribute(Doctrine_Core::ATTR_SEQCOL_NAME);
        $this->manager->setAttribute(Doctrine_Core::ATTR_SEQCOL_NAME, 'sequence');

        $this->assertEquals('sequence', $this->manager->getAttribute(Doctrine_Core::ATTR_SEQCOL_NAME));
        $this->manager->setAttribute(Doctrine_Core::ATTR_SEQCOL_NAME, $original);
    }

    public function testValidatorAttributeAcceptsBooleans(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, true);

        $this->assertEquals(true, $this->manager->getAttribute(Doctrine_Core::ATTR_VALIDATE));
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, false);
    }

    public function testDefaultPortabilityAttributeValueIsAll(): void
    {
        $this->assertEquals(Doctrine_Core::PORTABILITY_NONE, $this->manager->getAttribute(Doctrine_Core::ATTR_PORTABILITY));
    }

    public function testPortabilityAttributeAcceptsPortabilityConstants(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_RTRIM | Doctrine_Core::PORTABILITY_FIX_CASE);

        $this->assertEquals(
            $this->manager->getAttribute(Doctrine_Core::ATTR_PORTABILITY),
            Doctrine_Core::PORTABILITY_RTRIM | Doctrine_Core::PORTABILITY_FIX_CASE,
        );
        $this->manager->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_ALL);
    }

    public function testDefaultListenerIsDoctrineEventListener(): void
    {
        $this->assertInstanceOf(Doctrine_EventListener::class, $this->manager->getAttribute(Doctrine_Core::ATTR_LISTENER));
    }

    public function testListenerAttributeAcceptsEventListenerObjects(): void
    {
        $original = $this->manager->getAttribute(Doctrine_Core::ATTR_LISTENER);
        $this->manager->setAttribute(Doctrine_Core::ATTR_LISTENER, new Doctrine_EventListener());

        $this->assertInstanceOf(Doctrine_EventListener::class, $this->manager->getAttribute(Doctrine_Core::ATTR_LISTENER));
        $this->manager->setAttribute(Doctrine_Core::ATTR_LISTENER, $original);
    }

    public function testCollectionKeyAttributeAcceptsValidColumnName(): void
    {
        $original = $this->connection->getTable('User')->getAttribute(Doctrine_Core::ATTR_COLL_KEY);
        $this->connection->getTable('User')->setAttribute(Doctrine_Core::ATTR_COLL_KEY, 'name');
        $this->assertSame('name', $this->connection->getTable('User')->getAttribute(Doctrine_Core::ATTR_COLL_KEY));
        $this->connection->getTable('User')->setAttribute(Doctrine_Core::ATTR_COLL_KEY, $original);
    }

    public function testSettingInvalidColumnNameToCollectionKeyAttributeThrowsException(): void
    {
        $this->expectException(Exception::class);
        $this->connection->getTable('User')->setAttribute(Doctrine_Core::ATTR_COLL_KEY, 'unknown');
    }

    public function testSettingCollectionKeyAttributeOnOtherThanTableLevelThrowsException(): void
    {
        $this->expectException(Exception::class);
        $this->connection->setAttribute(Doctrine_Core::ATTR_COLL_KEY, 'name');
    }

    public function testGetAttributes(): void
    {
        $this->assertTrue(is_array($this->manager->getAttributes()));
    }
}
