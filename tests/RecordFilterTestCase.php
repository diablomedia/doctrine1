<?php
#[\PHPUnit\Framework\Attributes\Group('record')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_RecordFilterTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('RecordFilterTest');

        parent::prepareTables();
    }

    public function testValueWrapper(): void
    {
        $orig = Doctrine_Manager::getInstance()->getAttribute(Doctrine_Core::ATTR_AUTO_ACCESSOR_OVERRIDE);
        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_AUTO_ACCESSOR_OVERRIDE, true);

        $e           = new RecordFilterTest;
        $e->name     = 'something';
        $e->password = '123';

        $this->assertEquals('SOMETHING', $e->get('name'));

        // test repeated calls
        $this->assertEquals('SOMETHING', $e->get('name'));
        $this->assertEquals(null, $e->id);
        $this->assertEquals('something', $e->rawGet('name'));
        $this->assertEquals('202cb962ac59075b964b07152d234b70', $e->password);

        $e->save();

        $this->assertEquals(1, $e->id);
        $this->assertEquals('SOMETHING', $e->name);
        $this->assertEquals('something', $e->rawGet('name'));
        $this->assertEquals('202cb962ac59075b964b07152d234b70', $e->password);

        $this->connection->clear();

        $e->refresh();

        $this->assertEquals(1, $e->id);
        $this->assertEquals('SOMETHING', $e->name);
        $this->assertEquals('something', $e->rawGet('name'));
        $this->assertEquals('202cb962ac59075b964b07152d234b70', $e->password);

        $this->connection->clear();

        $e = $e->getTable()->find($e->id);
        self::assertInstanceOf(RecordFilterTest::class, $e);

        $this->assertEquals(1, $e->id);
        $this->assertEquals('SOMETHING', $e->name);
        $this->assertEquals('something', $e->rawGet('name'));
        $this->assertEquals('202cb962ac59075b964b07152d234b70', $e->password);

        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_AUTO_ACCESSOR_OVERRIDE, $orig);
    }
}
