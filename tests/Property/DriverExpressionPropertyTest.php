<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;

final class DriverExpressionPropertyTest extends Doctrine_UnitTestCase
{
    use TestTrait;

    protected const MOCK_DRIVER = 'Pgsql';

    public function testConcatenationPreservesOperandOrderAndDuplicates(): void
    {
        $oracle = new Doctrine_Expression_Oracle($this->mockConnection('Oracle'));
        $postgres = new Doctrine_Expression_Pgsql($this->conn);
        $this->forAll(Generators::seq(Generators::elements(['a', 'b', 'LOWER(c)', "' '", '?'])))
            ->then(function (array $terms) use ($oracle, $postgres): void {
                $expected = implode(' || ', $terms);
                self::assertSame($expected, $oracle->concat(...$terms));
                self::assertSame($expected, $postgres->concat(...$terms));
            });
    }

    public function testPostgresLimitRemovesTrailingSemicolonBeforeOffset(): void
    {
        $this->forAll(Generators::choose(1, 1000), Generators::choose(1, 1000))
            ->then(function (int $limit, int $offset): void {
                $sql = 'SELECT id FROM account ORDER BY id';
                self::assertSame("$sql LIMIT $limit OFFSET $offset", $this->conn->modifyLimitQuery($sql . ';  ', $limit, $offset));
            });
    }

    public function testOraclePaginationUsesInclusiveOneBasedBounds(): void
    {
        $oracle = $this->mockConnection('Oracle');
        $this->forAll(Generators::choose(1, 1000), Generators::choose(1, 1000))
            ->then(function (int $limit, int $offset) use ($oracle): void {
                $first = $offset + 1;
                $last = $offset + $limit;
                self::assertStringEndsWith("BETWEEN $first AND $last", $oracle->modifyLimitQuery('SELECT 1', $limit, $offset));
                self::assertSame(
                    "SELECT a.* FROM ( SELECT 1 FROM dual ) a WHERE ROWNUM <= $limit",
                    $oracle->modifyLimitQuery('SELECT 1', $limit, false),
                );
            });
    }

    private function mockConnection(string $driver): Doctrine_Connection
    {
        $connection = $this->manager->openConnection(new Doctrine_Adapter_Mock($driver), $driver);
        $connection->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_ENUM, false);

        return $connection;
    }

    /** @return list<Doctrine_DataDict_Pgsql|Doctrine_DataDict_Mssql|Doctrine_DataDict_Oracle|Doctrine_DataDict_Mysql|Doctrine_DataDict_Sqlite> */
    private function dictionaries(): array
    {
        return [
            new Doctrine_DataDict_Pgsql($this->conn),
            new Doctrine_DataDict_Mssql($this->mockConnection('Mssql')),
            new Doctrine_DataDict_Oracle($this->mockConnection('Oracle')),
            new Doctrine_DataDict_Mysql($this->mockConnection('Mysql')),
            new Doctrine_DataDict_Sqlite($this->mockConnection('Sqlite')),
        ];
    }

    public function testUnknownNativeTypesKeepTheirNameAndOptionalWidth(): void
    {
        $dictionaries = $this->dictionaries();
        $this->forAll(Generators::choose(1, 255))->then(function (int $width) use ($dictionaries): void {
            foreach ($dictionaries as $dictionary) {
                self::assertSame('CUSTOM', $dictionary->getNativeDeclaration(['type' => 'CUSTOM']));
                self::assertSame("CUSTOM($width)", $dictionary->getNativeDeclaration(['type' => 'CUSTOM', 'length' => $width]));
            }
        });
    }

    public function testEnumDefaultAndExplicitLengths(): void
    {
        foreach ($this->dictionaries() as $dictionary) {
            $type = $dictionary instanceof Doctrine_DataDict_Oracle ? 'VARCHAR2' : 'VARCHAR';
            self::assertSame($type . '(255)', $dictionary->getNativeDeclaration(['type' => 'enum']));
            self::assertSame($type . '(12)', $dictionary->getNativeDeclaration(['type' => 'enum', 'length' => 12]));
        }
    }
}
