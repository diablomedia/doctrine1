<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class ConditionPropertyTest extends QueryPropertyTestBase
{
    private const VALUES = [1 => null, 2 => 0, 3 => 1, 4 => 3, 5 => 4, 6 => 6, 7 => 9, 8 => 4];

    protected function setUp(): void
    {
        parent::setUp();
        $children = $this->connection->getTable(PropertyQueryChild::class);
        $children->export();
        foreach (self::VALUES as $id => $value) {
            $this->connection->insert($children, ['id' => $id, 'item_id' => $value]);
        }
    }

    /** @return array{string, list<int>} */
    private static function compile(array $tree): array
    {
        $op = $tree[0];
        if ($op === 'NOT') {
            [$child, $params] = self::compile($tree[1]);
            return ["NOT ($child)", $params];
        }
        if ($op === 'AND' || $op === 'OR') {
            [$left, $first] = self::compile($tree[1]);
            [$right, $second] = self::compile($tree[2]);
            return ["($left $op $right)", [...$first, ...$second]];
        }
        return match ($op) {
            'IN' => ['c.item_id IN (?, ?)', [$tree[1], $tree[2]]],
            'BETWEEN', 'NOT BETWEEN' => ["c.item_id $op ? AND ?", [$tree[1], $tree[2]]],
            'IS NULL', 'IS NOT NULL' => ["c.item_id $op", []],
            default => throw new LogicException("Unexpected condition $op"),
        };
    }

    // SQL UNKNOWN propagates through NOT. Only TRUE qualifies a row for WHERE.
    private static function evaluate(array $tree, ?int $value): ?bool
    {
        $op = $tree[0];
        if ($op === 'NOT') {
            $child = self::evaluate($tree[1], $value);
            return $child === null ? null : !$child;
        }
        if ($op === 'AND' || $op === 'OR') {
            $left = self::evaluate($tree[1], $value);
            $right = self::evaluate($tree[2], $value);
            $decisive = $op === 'OR';
            if ($left === $decisive || $right === $decisive) {
                return $decisive;
            }
            return $left === null || $right === null ? null : !$decisive;
        }
        return match ($op) {
            'IS NULL' => $value === null,
            'IS NOT NULL' => $value !== null,
            'IN' => $value === null ? null : in_array($value, [$tree[1], $tree[2]], true),
            'BETWEEN' => $value === null ? null : $value >= $tree[1] && $value <= $tree[2],
            'NOT BETWEEN' => $value === null ? null : $value < $tree[1] || $value > $tree[2],
            default => throw new LogicException("Unexpected condition $op"),
        };
    }

    public function testNestedPredicatesRespectGroupingAndSqlNullSemantics(): void
    {
        $this->forAll(DoctrineGenerators::conditionTree())->withMaxSize(8)->then(function (array $tree): void {
            [$where, $params] = self::compile($tree);
            $expected = array_keys(array_filter(self::VALUES, static fn(?int $v): bool => self::evaluate($tree, $v) === true));
            $query = Doctrine_Query::create($this->connection)
                ->parseDqlQuery("SELECT c.id FROM PropertyQueryChild c WHERE $where ORDER BY c.id");
            $rows = $query->fetchArray($params);
            self::assertSame($expected, Doctrine_TestDatabase::resultColumn($rows, 'id'), $where . json_encode($params, JSON_THROW_ON_ERROR));
        });
    }

    public function testCorrelatedExistsAndNotExistsPartitionParents(): void
    {
        $this->forAll(Generators::choose(1, 9), Generators::choose(0, 9))
            ->then(function (int $childMin, int $parentMin): void {
                $owners = array_filter(self::VALUES, static fn(int $id): bool => $id >= $childMin, ARRAY_FILTER_USE_KEY);
                foreach (['EXISTS', 'NOT EXISTS'] as $op) {
                    $expected = array_filter(self::STORED_IDS, static fn(int $id): bool
                        => $id >= $parentMin && in_array($id, $owners, true) === ($op === 'EXISTS'));
                    $query = $this->table->createQuery('i')
                        ->where("$op (SELECT c.id FROM PropertyQueryChild c WHERE c.item_id = i.id AND c.id >= ?)", $childMin)
                        ->andWhere('i.id >= ?', $parentMin)->orderBy('i.id');
                    self::assertSame(array_values($expected), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'id'));
                }
            });
    }

    public function testBetweenAndNotBetweenPartitionNonNullRowsWithinAnotherFilter(): void
    {
        $this->forAll(Generators::choose(0, 9), Generators::choose(0, 9), Generators::choose(1, 8))
            ->then(function (int $low, int $high, int $start): void {
                foreach (['BETWEEN', 'NOT BETWEEN'] as $op) {
                    $expected = [];
                    foreach (self::VALUES as $id => $value) {
                        if ($id >= $start && $value !== null && ($value >= $low && $value <= $high) === ($op === 'BETWEEN')) {
                            $expected[] = $id;
                        }
                    }
                    $query = Doctrine_Query::create($this->connection)->from('PropertyQueryChild c')
                        ->where("c.item_id $op ? AND ? AND c.id >= ?", [$low, $high, $start])->orderBy('c.id');
                    self::assertSame($expected, Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'id'));
                }
            });
    }
}
