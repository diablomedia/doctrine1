<?php

/**
 * Doctrine_Record_InheritanceTestCase
 *
 * This test case demonstrates the use of inheritance involving subclasses of
 * Doctrine_Record.  This type of inheritance is heavily used in sfDoctrine,
 * and as new inheritance-related features get added to Doctrine it seems to
 * be an area where subtle breakage can sneak in.
 *
 * @package     Doctrine
 * @author      David Brewer <dbrewer@secondstory.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */

#[\PHPUnit\Framework\Attributes\Group('record')]
class Doctrine_Record_InheritanceTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables()
    {
        $this->tables = array_merge($this->tables, array('SymfonyRecord'));
        parent::prepareTables();
    }
    public function prepareData()
    {
        parent::prepareData();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $record         = new SymfonyRecord();
        $record['name'] = 'Test me';
        $record->save();
    }

    public function testInit(): void
    {
        $this->assertCount(1, $this->conn->query('FROM SymfonyRecord'));
    }

    public function testInstantiatingRecordWithAbstractParents(): void
    {
        // load our record
        $record = Doctrine_Query::create()->query(
            'SELECT * FROM SymfonyRecord r',
            array()
        )->getFirst();

        // did we get a record object?
        $this->assertInstanceOf(SymfonyRecord::class, $record);
        $this->assertTrue($record->exists());

        // does it have the appropriate parentage?
        $this->assertInstanceOf(PluginSymfonyRecord::class, $record);
        $this->assertInstanceOf(BaseSymfonyRecord::class, $record);
        $this->assertInstanceOf(Doctrine_Record::class, $record);

        // does it have the expected data?
        $this->assertEquals('Test me', $record['name']);
    }
}
