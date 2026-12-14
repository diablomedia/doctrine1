<?php
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1783TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Ticket_1783';
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);
        parent::prepareTables();
    }

    public function testValidateLargeIntegers(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);

        $test         = new Ticket_1783();
        $test->bigint = PHP_INT_MAX + 1;

        $this->assertTrue($test->isValid());

        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }
}

/**
 * @property float|int|string|null $bigint
 */
class Ticket_1783 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('bigint', 'integer', null, array('type' => 'integer', 'unsigned' => true));
    }
}
