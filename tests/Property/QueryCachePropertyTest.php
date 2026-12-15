<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class QueryCachePropertyTest extends QueryPropertyTestBase
{
    private function items(): Doctrine_Query
    {
        return $this->table->createQuery('i')->where('i.id IN ? AND i.id <> ?')->orderBy('i.id');
    }

    public function testQueryCacheReusesSqlOnlyForMatchingParameterShapes(): void
    {
        $id = Generators::elements([...self::STORED_IDS, 99]);
        $this->forAll($id, Generators::seq($id), $id)->withMaxSize(10)
            ->then(function (int $first, array $rest, int $excluded): void {
                $cache = new PropertyQueryCache();
                $ids = [$first, ...$rest];
                $other = [$excluded, ...array_reverse($rest)];
                // Change values, grow the IN list, then return to its original size.
                $cases = [[$ids, $excluded], [$other, $first], [[...$ids, $excluded], $first], [$ids, $excluded]];
                foreach ($cases as $index => $params) {
                    $expected = $this->items()->fetchArray($params);
                    $actual = $this->items()->useQueryCache($cache)->fetchArray($params);
                    self::assertSame($expected, $actual);
                    self::assertSame([0, 1, 1, 2][$index], $cache->hits);
                }
            });
    }

    public function testQueryCacheDistinguishesWhereOneListEndsAndTheNextBegins(): void
    {
        $this->forAll(Generators::elements(self::STORED_IDS), Generators::elements(self::STORED_IDS))
            ->then(function (int $first, int $last): void {
                $cache = new PropertyQueryCache();
                // (1, 11) and (11, 1) have the same total and would collide without a separator.
                $long = [...self::STORED_IDS, ...self::STORED_IDS, 99];
                $cases = [[[$first], $long], [$first, $long], [$long, [$last]], [$long, $last]];
                foreach ($cases as $index => $params) {
                    $query = $this->table->createQuery('i')->where('i.id IN ? AND i.id IN ?')->useQueryCache($cache);
                    self::assertSame([['id' => $index < 2 ? $first : $last]], $query->fetchArray($params));
                    self::assertSame([0, 1, 1, 2][$index], $cache->hits);
                }
            });
    }

    public function testCachedQueriesRespectComponentBindingsAndExplicitConnections(): void
    {
        $other = Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
        Doctrine_TestDatabase::createSessionTable($other, PropertyQueryItem::class);
        $other->insert($other->getTable(PropertyQueryItem::class), ['id' => 99]);
        Doctrine_Manager::getInstance()->bindComponent(PropertyQueryItem::class, $this->connection->getName());

        $this->forAll(Generators::choose(0, 10), Generators::bool())
            ->then(function (int $minimum, bool $explicitFirst) use ($other): void {
                $plans = new PropertyQueryCache();
                $results = new PropertyQueryCache();
                $ids = array_values(array_filter(self::STORED_IDS, static fn(int $id): bool => $id >= $minimum));
                foreach ([$explicitFirst, !$explicitFirst, $explicitFirst] as $hits => $explicit) {
                    $connection = $explicit ? $other : $this->connection;
                    $expected = $explicit ? [99] : $ids;
                    $query = Doctrine_Query::create($explicit ? $other : null)
                        ->from('PropertyQueryItem i')->where('i.id >= ?', $minimum)->orderBy('i.id')->useQueryCache($plans);
                    $result = $query->fetchArray();
                    self::assertSame($hits, $plans->hits);
                    self::assertSame($connection, $query->getConnection());
                    self::assertSame($expected, Doctrine_TestDatabase::resultColumn($result, 'id'));

                    // The two sessions can reuse SQL but must never share rows.
                    $rows = Doctrine_Query::create($connection)->from('PropertyQueryItem i')
                        ->where('i.id >= ?', $minimum)->orderBy('i.id')->useResultCache($results)->fetchArray();
                    self::assertSame($expected, Doctrine_TestDatabase::resultColumn($rows, 'id'));
                    self::assertSame($hits === 2 ? 1 : 0, $results->hits);
                }
            });
    }

    public function testResultCacheSeparatesParameterValuesAndHydrationModes(): void
    {
        $this->forAll(Generators::elements(self::STORED_IDS), Generators::seq(Generators::elements(self::STORED_IDS)))
            ->withMaxSize(8)->then(function (int $first, array $rest): void {
                $cache = new Doctrine_Cache_Array();
                $ids = [$first, ...$rest];
                $modes = [Doctrine_Core::HYDRATE_ARRAY, Doctrine_Core::HYDRATE_SCALAR, Doctrine_Core::HYDRATE_RECORD];
                foreach ($modes as $mode) {
                    foreach ([[$ids, 99], [$ids, $first]] as $params) {
                        $expected = $this->items()->execute($params, $mode);
                        $before = $this->connection->count();
                        foreach (['miss', 'hit'] as $phase) {
                            $result = $this->items()->useResultCache($cache)->execute($params, $mode);
                            self::assertSame($before + 1, $this->connection->count(), "$phase for mode $mode");
                            if ($expected instanceof Doctrine_Collection) {
                                self::assertInstanceOf(Doctrine_Collection::class, $result);
                                self::assertSame($expected->toArray(), $result->toArray());
                            } else {
                                self::assertSame($expected, $result);
                            }
                        }
                    }
                }
            });
    }

    public function testExpiringOneResultRefreshesOnlyThatEntry(): void
    {
        $this->forAll(Generators::elements(self::STORED_IDS), Generators::choose(0, 10))
            ->then(function (int $id, int $minimum): void {
                $cache = new Doctrine_Cache_Array();
                $query = $this->table->createQuery('i')->where('i.id >= ?', $minimum)->orderBy('i.id');
                $all = $this->table->createQuery('i')->orderBy('i.id');
                $original = $query->useResultCache($cache)->fetchArray();
                $other = $all->useResultCache($cache)->fetchArray();
                $this->connection->beginTransaction();
                try {
                    $this->connection->delete($this->table, ['id' => $id]);
                    self::assertSame($original, $query->fetchArray());
                    $expected = array_values(array_filter(self::STORED_IDS, static fn(int $row): bool => $row >= $minimum && $row !== $id));
                    $fresh = $query->expireResultCache()->fetchArray();
                    self::assertSame($expected, Doctrine_TestDatabase::resultColumn($fresh, 'id'));
                    $before = $this->connection->count();
                    self::assertSame($fresh, $query->expireResultCache(false)->fetchArray());
                    self::assertSame($other, $all->fetchArray());
                    self::assertSame($before, $this->connection->count());
                } finally {
                    $this->connection->rollback();
                }
            });
    }
}

final class PropertyQueryCache extends Doctrine_Cache_Array
{
    public int $hits = 0;

    public function fetch($id, $testCacheValidity = true): mixed
    {
        $value = parent::fetch($id, $testCacheValidity);
        if ($value !== false) {
            ++$this->hits;
        }
        return $value;
    }
}
