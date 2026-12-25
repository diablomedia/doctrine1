<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class QueryTest extends QueryPropertyTestBase
{
    private function orderedItems(): Doctrine_Query
    {
        return $this->table->createQuery('item')->orderBy('item.id ASC');
    }

    public function testEditingACompiledQueryMatchesRebuildingItsFilters(): void
    {
        $steps = [];
        foreach (['where', 'andWhere', 'orWhere'] as $method) {
            foreach ([0, ...self::STORED_IDS, 10] as $value) {
                $steps[] = [$method, $value];
            }
        }
        $this->forAll(Generators::seq(Generators::elements($steps)))->withMaxSize(16)
            ->then(function (array $operations): void {
                $query = $this->orderedItems()->where('item.id >= ?', 0);
                $ranges = [[0, 10]];
                $history = json_encode($operations, JSON_THROW_ON_ERROR);
                foreach ($operations as $step => [$method, $value]) {
                    // AND binds to the latest range. A new WHERE discards every earlier range.
                    if ($method === 'where') {
                        $query->where('item.id >= ?', $value);
                        $ranges = [[$value, 10]];
                    } elseif ($method === 'orWhere') {
                        $query->orWhere('item.id >= ?', $value);
                        $ranges[] = [$value, 10];
                    } else {
                        $query->andWhere('item.id <= ?', $value);
                        $last = array_key_last($ranges);
                        $ranges[$last][1] = min($ranges[$last][1], $value);
                    }

                    $rebuilt = $this->orderedItems();
                    $matches = [];
                    foreach ($ranges as [$min, $max]) {
                        $rebuilt->orWhere('item.id BETWEEN ? AND ?', [$min, $max]);
                        $matches += array_filter(self::STORED_IDS, static fn(int $id): bool => $id >= $min && $id <= $max);
                    }
                    ksort($matches);
                    $context = "Step $step in $history";
                    self::assertSame(array_values($matches), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'id'), $context);
                    self::assertSame(array_values($matches), Doctrine_TestDatabase::resultColumn($rebuilt->fetchArray(), 'id'), $context);
                }
            });
    }

    public function testRebindingListsOfDifferentSizesMatchesWhereIn(): void
    {
        $id = Generators::elements([0, ...self::STORED_IDS, 10]);
        $this->forAll($id, Generators::seq($id), $id)->withMaxSize(12)
            ->then(function (int $first, array $rest, int $excluded): void {
                $parsed = Doctrine_Query::create($this->connection)->parseDqlQuery(
                    'SELECT item.id FROM PropertyQueryItem item WHERE item.id IN ? AND item.id <> ? ORDER BY item.id',
                );
                foreach ([[$first], [$first, ...$rest, $first], [$excluded]] as $ids) {
                    $built = $this->orderedItems()->whereIn('item.id', $ids)->andWhere('item.id <> ?', $excluded);
                    $expected = array_values(array_diff(array_intersect(self::STORED_IDS, $ids), [$excluded]));
                    self::assertSame($expected, Doctrine_TestDatabase::resultColumn($built->fetchArray(), 'id'));
                    self::assertSame($expected, Doctrine_TestDatabase::resultColumn($parsed->fetchArray([$ids, $excluded]), 'id'));
                }
            });
    }

    public function testWhereInAndWhereNotInPartitionTheStoredRows(): void
    {
        // An empty list intentionally omits the predicate in Doctrine 1.
        $id = Generators::choose(0, 10);
        $this->forAll($id, Generators::seq($id))->then(function (int $first, array $rest): void {
            $ids      = [$first, ...$rest];
            $included = $this->orderedItems()->whereIn('item.id', $ids)->fetchArray();
            self::assertIsArray($included);
            $excluded = $this->orderedItems()->whereNotIn('item.id', $ids)->fetchArray();
            self::assertIsArray($excluded);

            self::assertSame(array_values(array_intersect(self::STORED_IDS, $ids)), array_column($included, 'id'));
            self::assertSame(array_values(array_diff(self::STORED_IDS, $ids)), array_column($excluded, 'id'));
        });
    }

    public function testPaginationSlicesFilteredRowsAndCountIgnoresPagination(): void
    {
        $this->forAll(
            Generators::choose(0, 10),
            Generators::choose(0, 6),
            Generators::choose(1, 6),
            Generators::bool(),
        )->then(function (int $minimum, int $offset, int $limit, bool $descending): void {
            $ids = array_filter(self::STORED_IDS, static fn(int $id): bool => $id >= $minimum);
            if ($descending) {
                $ids = array_reverse($ids);
            }

            $query = $this->table->createQuery('item')
                ->where('item.id >= ?', $minimum)
                ->orderBy($descending ? 'item.id DESC' : 'item.id ASC')
                ->offset($offset)
                ->limit($limit);

            self::assertSame(count($ids), $query->count());
            self::assertSame(array_slice($ids, $offset, $limit), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'id'));
        });
    }

    public function testAddingABoundToACopyLeavesTheOriginalQueryIndependent(): void
    {
        $this->forAll(Generators::choose(0, 10), Generators::choose(0, 10))
            ->then(function (int $lower, int $upper): void {
                $original = $this->orderedItems()->where('item.id >= ?', $lower);
                $copy     = $original->copy()->andWhere('item.id <= ?', $upper);

                $ids     = array_filter(self::STORED_IDS, static fn(int $id): bool => $id >= $lower);
                $bounded = array_filter($ids, static fn(int $id): bool => $id <= $upper);
                self::assertSame(array_values($bounded), Doctrine_TestDatabase::resultColumn($copy->fetchArray(), 'id'));
                self::assertSame(array_values($ids), Doctrine_TestDatabase::resultColumn($original->fetchArray(), 'id'));
            });
    }

    public function testRollbackRestoresTheOriginalRowsAfterDeletesAndInserts(): void
    {
        $this->forAll(Generators::elements(self::STORED_IDS), Generators::choose(10, 1000))
            ->then(function (int $removed, int $added): void {
                $this->connection->beginTransaction();
                try {
                    $this->connection->delete($this->table, ['id' => $removed]);
                    $this->connection->insert($this->table, ['id' => $added]);
                    $expected = [...array_diff(self::STORED_IDS, [$removed]), $added];
                    self::assertSame($expected, Doctrine_TestDatabase::resultColumn($this->orderedItems()->fetchArray(), 'id'));
                } finally {
                    $this->connection->rollback();
                }

                self::assertSame(self::STORED_IDS, Doctrine_TestDatabase::resultColumn($this->orderedItems()->fetchArray(), 'id'));
            });
    }

    public function testLeftJoinGroupsChildrenAndPreservesItemsWithNoChildren(): void
    {
        $children = $this->connection->getTable(PropertyQueryChild::class);
        $children->export();

        $this->forAll(Generators::seq(Generators::elements(self::STORED_IDS)))
            ->then(function (array $parentIds) use ($children): void {
                $expected = array_fill_keys(self::STORED_IDS, []);
                $this->connection->beginTransaction();
                try {
                    foreach ($parentIds as $index => $parentId) {
                        $id = $index + 1;
                        $this->connection->insert($children, ['id' => $id, 'item_id' => $parentId]);
                        $expected[$parentId][] = $id;
                    }

                    $query = $this->orderedItems()->leftJoin('item.Children child')->addOrderBy('child.id ASC');
                    $rows  = $query->fetchArray();
                    self::assertIsArray($rows);
                    self::assertSame(count(self::STORED_IDS), $query->count());
                    self::assertSame(self::STORED_IDS, array_column($rows, 'id'));
                    foreach ($rows as $row) {
                        self::assertSame($expected[$row['id']], array_column($row['Children'], 'id'));
                    }
                } finally {
                    $this->connection->rollback();
                }
            });
    }
}
