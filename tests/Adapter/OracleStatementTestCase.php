<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class OracleStatementTestCase extends TestCase
{
    // These OCI functions must never be installed in the main test process.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testOracleStatementTranslatesPositionsAndPreservesNamedArguments(): void
    {
        if (extension_loaded('oci8')) {
            self::markTestSkipped('The OCI test double requires an interpreter without OCI8.');
        }
        require __DIR__ . '/OracleFunctions.php';

        $adapter = $this->createStub(Doctrine_Adapter_Oracle::class);
        $adapter->method('getAttribute')->willReturn(Doctrine_Core::ERRMODE_EXCEPTION);
        $statement = new Doctrine_Adapter_Statement_Oracle($adapter, 'SELECT ?, :name, ? FROM dual', 0);
        self::assertSame('SELECT :oci_b_var_1, :name, :oci_b_var_2 FROM dual', OracleStatementDouble::$sql);

        $value = 'before';
        $statement->bindParam(1, $value);
        $statement->bindValue(':name', 'literal');
        $value = 'after';
        self::assertSame([':oci_b_var_1' => 'after', ':name' => 'literal'], OracleStatementDouble::$bindings);
        self::assertSame('second', $statement->fetchColumn(1));
        self::assertSame('column2', $statement->getColumnMeta(1)['name']);

        $object = $statement->fetchObject(OracleStatementRow::class, [42, 'label' => 'test']);
        self::assertInstanceOf(OracleStatementRow::class, $object);
        self::assertSame([42, 'test', 'row'], [$object->id, $object->label, $object->title]);

        self::assertSame(123, $statement->errorCode());
        self::assertSame('failed : SELECT', $statement->errorInfo());
        $this->expectException(Doctrine_Adapter_Exception::class);
        $this->expectExceptionMessage('failed : SELECT');
        $statement->bindValue(':missing', 1);
    }
}

final class OracleStatementRow
{
    public string $title;

    public function __construct(public int $id, public string $label) {}
}
