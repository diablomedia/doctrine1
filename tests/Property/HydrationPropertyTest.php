<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class HydrationPropertyTest extends JoinedQueryPropertyTestBase
{
    public function testFlatHydratorsPreserveTypesAndOrderingWhenSwitchingModes(): void
    {
        $this->forAll(Generators::choose(0, 12), Generators::choose(1, 7), Generators::bool())
            ->then(function (int $minimum, int $limit, bool $descending): void {
                $rows = array_filter(self::CHILDREN, static fn(array $row): bool => $row['id'] >= $minimum);
                $expected = array_slice($descending ? array_reverse($rows) : $rows, 0, $limit);
                $scalar = [];
                foreach ($expected as $row) {
                    $scalar[] = [
                        'c_id' => $row['id'],
                        'c_item_id' => $row['item_id'],
                        'c_enabled' => $row['enabled'],
                        'c_label' => $row['label'],
                    ];
                }

                $query = Doctrine_Query::create($this->connection)->from('PropertyQueryChild c')
                    ->where('c.id >= ?', $minimum)->orderBy($descending ? 'c.id DESC' : 'c.id ASC')->limit($limit);
                self::assertSame($scalar, $query->execute([], Doctrine_Core::HYDRATE_SCALAR));
                self::assertSame($expected, $query->execute([], Doctrine_Core::HYDRATE_ARRAY_SHALLOW));
                self::assertSame($expected, $query->fetchArray());
                $records = $query->execute([], Doctrine_Core::HYDRATE_RECORD);
                self::assertInstanceOf(Doctrine_Collection::class, $records);
                self::assertSame($expected, $records->toArray());
            });
    }

    public function testIndexedJoinsPreserveParentAndChildKeysInArraysAndRecords(): void
    {
        $this->forAll(Generators::choose(0, 12), Generators::bool(), Generators::bool())
            ->then(function (int $minimum, bool $inner, bool $descending): void {
                $this->connection->clear();
                $expected = [];
                foreach (self::STORED_IDS as $id) {
                    $children = self::childrenById($id, $minimum);
                    if (!$inner || $children !== []) {
                        $expected[$id] = ['id' => $id, 'Children' => $descending ? array_reverse($children, true) : $children];
                    }
                }

                $query = $this->table->createQuery('i INDEXBY i.id');
                $join = 'i.Children c WITH c.id >= ? INDEXBY c.id';
                if ($inner) {
                    $query->innerJoin($join, $minimum);
                } else {
                    $query->leftJoin($join, $minimum);
                }
                $query->orderBy('i.id')->addOrderBy($descending ? 'c.id DESC' : 'c.id ASC');
                self::assertSame($expected, $query->fetchArray());
                $records = $query->execute([], Doctrine_Core::HYDRATE_RECORD);
                self::assertInstanceOf(Doctrine_Collection::class, $records);
                self::assertSame($expected, $records->toArray());
            });
    }

    public function testJoinedPaginationSlicesParentsWithoutTruncatingChildren(): void
    {
        $this->forAll(Generators::choose(0, 10), Generators::choose(0, 5), Generators::choose(1, 5), Generators::bool())
            ->then(function (int $minimum, int $offset, int $limit, bool $descending): void {
                $ids = array_filter(self::STORED_IDS, static fn(int $id): bool => $id >= $minimum);
                $page = array_slice($descending ? array_reverse($ids) : $ids, $offset, $limit);
                $query = $this->table->createQuery('i')->leftJoin('i.Children c')
                    ->where('i.id >= ?', $minimum)->orderBy($descending ? 'i.id DESC' : 'i.id ASC')
                    ->limit($limit)->offset($offset);

                self::assertSame(count($ids), $query->count());
                $rows = $query->fetchArray();
                self::assertIsArray($rows);
                self::assertSame($page, array_column($rows, 'id'));
                foreach ($rows as $row) {
                    // Only parent order is specified, so sibling order is driver-dependent.
                    $actual = array_column($row['Children'], 'id');
                    sort($actual);
                    self::assertSame(array_keys(self::childrenById($row['id'])), $actual);
                }
            });
    }

    public function testFilteringAndSortingByOneChildPagesCompleteParents(): void
    {
        $this->forAll(
            Generators::elements(2, 5, 11),
            Generators::elements(3, 8),
            Generators::bool(),
            Generators::choose(0, 3),
            Generators::choose(1, 3),
            Generators::bool(),
        )->then(function (int $first, int $second, bool $third, int $offset, int $limit, bool $desc): void {
            // Pick one sort key per parent so ties between siblings cannot change the page.
            $selected = [$first, $second];
            if ($third) {
                $selected[] = 7;
            }
            $parents = array_intersect_key(array_column(self::CHILDREN, 'item_id', 'id'), array_flip($selected));
            $page = array_slice($desc ? array_reverse($parents) : $parents, $offset, $limit);
            $query = $this->table->createQuery('i')->select('i.*, c.*')
                ->innerJoin('i.Children s')->leftJoin('i.Children c')
                ->whereIn('s.id', $selected)->orderBy($desc ? 's.id DESC' : 's.id ASC')
                ->limit($limit)->offset($offset);

            self::assertSame(count($parents), $query->count());
            $rows = $query->fetchArray();
            self::assertIsArray($rows);
            self::assertSame($page, array_column($rows, 'id'));
            foreach ($rows as $row) {
                self::assertEqualsCanonicalizing(array_values(self::childrenById($row['id'])), $row['Children']);
            }
        });
    }

    public function testUnfilteredPageSelectsParentIdsWithoutJoiningChildren(): void
    {
        $this->forAll(Generators::choose(0, 5), Generators::choose(1, 5))
            ->then(function (int $offset, int $limit): void {
                $query = $this->table->createQuery('i')->leftJoin('i.Children c')->limit($limit)->offset($offset);
                $rows = $query->fetchArray();
                self::assertIsArray($rows);
                self::assertTrue($query->isLimitSubqueryUsed());
                $childTable = $this->connection->getTable(PropertyQueryChild::class);
                self::assertStringNotContainsString($childTable->getTableName(), $query->getLimitSubquery());
                // Without ORDER BY, any page with the right number of distinct parents is valid.
                self::assertCount(min($limit, count(self::STORED_IDS) - $offset), array_unique(array_column($rows, 'id')));
                foreach ($rows as $row) {
                    self::assertEqualsCanonicalizing(array_values(self::childrenById($row['id'])), $row['Children']);
                }
            });
    }

    public function testCachedJoinsRebuildTheParentAliasAndBindFreshFilters(): void
    {
        $this->forAll(Generators::choose(0, 12), Generators::bool(), Generators::elements('i', 'owner'))
            ->then(function (int $minimum, bool $inner, string $alias): void {
                $cache = new PropertyQueryCache();
                foreach ([$minimum, 12 - $minimum] as $hits => $bound) {
                    $query = $this->table->createQuery($alias)->useQueryCache($cache);
                    $join = "$alias.Children c WITH c.id >= ?";
                    if ($inner) {
                        $query->innerJoin($join, $bound);
                    } else {
                        $query->leftJoin($join, $bound);
                    }
                    $expected = [];
                    foreach (self::STORED_IDS as $parent) {
                        $children = self::childrenById($parent, $bound);
                        if (!$inner || $children !== []) {
                            $expected[] = ['id' => $parent, 'Children' => array_values($children)];
                        }
                    }
                    self::assertSame($expected, $query->orderBy("$alias.id, c.id")->fetchArray());
                    self::assertSame($hits, $cache->hits);
                    self::assertSame($alias, $query->getQueryComponents()['c']['parent']);
                }
            });
    }

    public function testQueryCacheIsolatesPendingJoinConditionsWithIdenticalDql(): void
    {
        $this->forAll(Generators::choose(0, 5), Generators::choose(6, 12))
            ->then(function (int $low, int $high): void {
                $cache = new PropertyQueryCache();
                foreach ([$low, $high, $low] as $step => $minimum) {
                    $query = $this->table->createQuery('i')->leftJoin('i.Children c')->orderBy('i.id, c.id');
                    $query->addPendingJoinCondition('c', "c.id >= $minimum");
                    $rows = $query->useQueryCache($cache)->fetchArray();
                    self::assertIsArray($rows);
                    self::assertSame(self::STORED_IDS, array_column($rows, 'id'));
                    foreach ($rows as $row) {
                        self::assertSame(array_values(self::childrenById($row['id'], $minimum)), $row['Children']);
                    }
                    self::assertSame($step === 2 ? 1 : 0, $cache->hits);
                }
            });
    }

    public function testJoinSubqueriesFilterOnlyTheMatchedChildren(): void
    {
        $this->forAll(Generators::choose(0, 12), Generators::bool())
            ->then(function (int $minimum, bool $exclude): void {
                $op = $exclude ? 'NOT IN' : 'IN';
                $query = $this->table->createQuery('i')
                    ->leftJoin("i.Children c WITH c.id $op (select s.id from PropertyQueryChild s where s.id >= ?)", $minimum)
                    ->orderBy('i.id, c.id');
                $rows = $query->fetchArray();
                self::assertIsArray($rows);
                self::assertSame(self::STORED_IDS, array_column($rows, 'id'));
                foreach ($rows as $row) {
                    $children = array_filter(self::childrenById($row['id']), static fn(array $child): bool
                        => ($child['id'] >= $minimum) !== $exclude);
                    self::assertSame(array_values($children), $row['Children']);
                }
            });
    }

    public function testGroupedQueriesBindJoinWhereAndHavingInClauseOrder(): void
    {
        $this->forAll(Generators::choose(0, 12), Generators::choose(0, 5), Generators::choose(4, 10))
            ->then(function (int $childMin, int $lower, int $upper): void {
                $expected = [];
                foreach (self::STORED_IDS as $id) {
                    if ($id >= $lower && $id <= $upper) {
                        $expected[] = ['id' => $id, 'total' => count(self::childrenById($id, $childMin))];
                    }
                }

                $built = $this->table->createQuery('i')->select('i.id')->addSelect('COUNT(c.id) AS total')
                    ->having('i.id <= ?', $upper)->where('i.id >= ?', $lower)
                    ->leftJoin('i.Children c WITH c.id >= ?', $childMin)->groupBy('i.id')->orderBy('i.id');
                $parsed = Doctrine_Query::create($this->connection)->parseDqlQuery(
                    'SELECT i.id, COUNT(c.id) AS total FROM PropertyQueryItem i LEFT JOIN i.Children c WITH c.id >= ?'
                    . ' WHERE i.id >= ? GROUP BY i.id HAVING i.id <= ? ORDER BY i.id',
                );
                $params = [$childMin, $lower, $upper];
                self::assertSame($params, $built->getFlattenedParams());
                self::assertSame($expected, $built->execute([], Doctrine_Core::HYDRATE_ARRAY_SHALLOW));
                self::assertSame($expected, $parsed->execute($params, Doctrine_Core::HYDRATE_ARRAY_SHALLOW));
            });
    }
}
