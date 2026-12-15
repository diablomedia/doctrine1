<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class TablePropertyTest extends TestCase
{
    use TestTrait;

    private Doctrine_Connection $connection;

    protected function setUp(): void
    {
        $this->connection = Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::getInstance()->closeConnection($this->connection);
    }

    public function testAliasesRoundTripAndPreserveLookupOrder(): void
    {
        $this->forAll(DoctrineGenerators::fieldStem(), Generators::elements(' as ', ' AS '), Generators::bool())
            ->then(function (string $stem, string $as, bool $prepend): void {
                $table  = new Doctrine_Table('PropertyMapping', $this->connection);
                $column = 'stored_' . strtolower($stem);
                $table->setColumn('item_id as itemId', 'integer');
                $table->setColumn(strtoupper($column) . $as . $stem, 'string', 32, [], $prepend);

                self::assertSame($column, $table->getColumnName($stem));
                self::assertSame($stem, $table->getFieldName($column));
                self::assertSame($table->getColumnDefinition($column), $table->getDefinitionOf($stem));
                self::assertSame('string', $table->getTypeOf($stem));
                self::assertSame("dctrn_find.$stem = ?", $table->buildFindByWhere($stem));
                self::assertSame("dctrn_find.$stem = ?", $table->buildFindByWhere($column));
                self::assertSame([$column, 'item_id', $column], $table->getColumnNames([$stem, 'itemId', $stem]));
                self::assertSame($prepend ? [$column, 'item_id'] : ['item_id', $column], $table->getColumnNames());
            });
    }

    public function testEquivalentNumericNamesKeepTheirMappingWithoutAnAliasOption(): void
    {
        $this->forAll(DoctrineGenerators::paddedInteger())->then(function (string $column): void {
            $field = (string) (int) $column;
            $table = new Doctrine_Table('PropertyMapping', $this->connection);
            $table->setColumn($column . ' as ' . $field, 'string', 20);

            self::assertSame($column, $table->getColumnName($field));
            self::assertSame($field, $table->getFieldName($column));
            self::assertArrayNotHasKey('alias', $table->getColumns()[$column]);
        });
    }

    public function testPreparingIntegerColumnsPreservesDigitsBeyondNativeIntegerRange(): void
    {
        $table = new Doctrine_Table('PropertyMapping', $this->connection);
        $table->setColumn('external_id AS externalId', 'integer', 8);
        $this->forAll(DoctrineGenerators::paddedInteger(), Generators::bool())
            ->then(static function (string $suffix, bool $negative) use ($table): void {
                $digits = ($negative ? '-' : '') . PHP_INT_MAX . $suffix;
                self::assertSame($digits, $table->prepareValue('externalId', $digits));
                self::assertNull($table->prepareValue('externalId', null));
            });
    }

    public function testFindersPreferTheLongestFieldRegardlessOfDeclarationOrder(): void
    {
        $this->forAll(DoctrineGenerators::fieldStem(), Generators::bool())
            ->then(function (string $stem, bool $prepend): void {
                $table  = new Doctrine_Table('PropertyMapping', $this->connection);
                $long   = $stem . 'Id';
                $column = Doctrine_Inflector::tableize($stem);
                $table->setColumn($column . ' AS ' . $stem, 'integer');
                $table->setColumn($column . '_id AS ' . $long, 'integer', null, [], $prepend);
                foreach ([$long, ucfirst($long), $column . '_id'] as $name) {
                    self::assertSame("dctrn_find.$long = ?", $table->buildFindByWhere($name));
                }
                $expression = ucfirst($long) . 'Or' . ucfirst($stem) . 'And' . ucfirst($long);
                self::assertSame(
                    "(dctrn_find.$long = ? OR dctrn_find.$stem = ?) AND dctrn_find.$long = ?",
                    $table->buildFindByWhere($expression),
                );
            });
    }

    public function testFindersRejectPartiallyRecognizedExpressions(): void
    {
        $this->forAll(DoctrineGenerators::fieldStem(), Generators::elements('', 'And', 'Or'))
            ->then(function (string $stem, string $operator): void {
                $table = new Doctrine_Table('PropertyMapping', $this->connection);
                $table->setColumn('stored_name AS ' . $stem, 'string');
                $expression = $stem . $operator . 'Unknown';
                try {
                    $table->buildFindByWhere($expression);
                    self::fail("Accepted an unknown field in $expression");
                } catch (Doctrine_Table_Exception $e) {
                    self::assertStringContainsString('Unknown', $e->getMessage());
                }
            });
    }

    public function testCompoundFindersReturnExactlyTheMatchingRows(): void
    {
        Doctrine_TestDatabase::prepareTables($this->connection, []);
        $table = $this->connection->getTable(Account::class);
        $table->setColumn('amount_code AS amountCode', 'integer');
        $table->export();
        $rows = [
            ['amountCode' => 0, 'amount' => 1, 'entity_id' => 1],
            ['amountCode' => 1, 'amount' => 0, 'entity_id' => 2],
            ['amountCode' => 2, 'amount' => 1, 'entity_id' => 2],
            ['amountCode' => 2, 'amount' => 2, 'entity_id' => 1],
        ];
        foreach ($rows as $index => $row) {
            $table->create(['id' => $index + 1] + $row)->save();
        }

        $this->forAll(Generators::choose(0, 3), Generators::choose(0, 3), Generators::choose(1, 2), Generators::bool())
            ->then(static function (int $code, int $amount, int $entity, bool $reverse) use ($rows, $table): void {
                $expected = [];
                foreach ($rows as $index => $row) {
                    if (($row['amountCode'] === $code || $row['amount'] === $amount) && $row['entity_id'] === $entity) {
                        $expected[] = $index + 1;
                    }
                }
                $finder  = $reverse ? 'findByAmountOrAmountCodeAndEntityId' : 'findByAmountCodeOrAmountAndEntityId';
                $args    = $reverse ? [$amount, $code] : [$code, $amount];
                $matches = $table->__call($finder, [...$args, $entity, Doctrine_Core::HYDRATE_ARRAY]);
                self::assertIsArray($matches);
                $ids = array_column($matches, 'id');
                sort($ids);
                self::assertSame($expected, $ids);
            });
    }
}
