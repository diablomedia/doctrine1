<?php

#[\PHPUnit\Framework\Attributes\Group('import')]
final class Doctrine_Import_MysqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mysql';

    public function testImportedColumnsDistinguishPrimaryAndUniqueKeys(): void
    {
        $conn = $this->getMockBuilder(Doctrine_Connection_Mysql::class)
            ->setConstructorArgs([$this->manager, $this->adapter])
            ->onlyMethods(['fetchAssoc'])
            ->getMock();
        $field = ['Type' => 'int(11)', 'Null' => 'NO', 'Default' => null, 'Extra' => ''];
        $conn->method('fetchAssoc')->willReturn([
            ['Field' => 'id', 'Key' => 'PRI'] + $field,
            ['Field' => 'code', 'Key' => 'UNI'] + $field,
        ]);

        $columns = (new Doctrine_Import_Mysql($conn))->listTableColumns('items');
        self::assertTrue($columns['id']['primary']);
        self::assertFalse($columns['code']['primary']);
    }
}
