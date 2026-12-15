<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class HydrationPropertyTest extends QueryPropertyTestBase
{
    // Interleave siblings and leave two parents empty so joined rows differ from parent rows.
    private const CHILDREN = [
        ['id' => 2, 'item_id' => 1, 'enabled' => true, 'label' => '0'],
        ['id' => 3, 'item_id' => 6, 'enabled' => false, 'label' => ''],
        ['id' => 5, 'item_id' => 1, 'enabled' => null, 'label' => null],
        ['id' => 7, 'item_id' => 4, 'enabled' => false, 'label' => '00'],
        ['id' => 8, 'item_id' => 6, 'enabled' => true, 'label' => 'é'],
        ['id' => 11, 'item_id' => 1, 'enabled' => false, 'label' => '0'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $table = $this->connection->getTable(PropertyQueryChild::class);
        $table->setColumn('enabled', 'boolean');
        $table->setColumn('label', 'string', 16);
        $table->export();
        foreach (self::CHILDREN as $row) {
            // A raw PDO insert would bind false as an empty string on MySQL.
            if ($row['enabled'] !== null) {
                $row['enabled'] = (int) $row['enabled'];
            }
            $this->connection->insert($table, $row);
        }
    }

    private static function childrenById(int $parent, int $minimum = 0): array
    {
        $rows = array_filter(self::CHILDREN, static fn(array $row): bool => $row['item_id'] === $parent && $row['id'] >= $minimum);
        return array_column($rows, null, 'id');
    }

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
