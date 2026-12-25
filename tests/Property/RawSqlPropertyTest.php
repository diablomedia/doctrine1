<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class RawSqlPropertyTest extends JoinedQueryPropertyTestBase
{
    public function testAliasedJoinsHydrateLikeDqlAndCountDistinctParents(): void
    {
        $this->forAll(Generators::choose(0, 10), Generators::choose(0, 12), Generators::bool(), Generators::bool())
            ->then(function (int $minimum, int $childMin, bool $inner, bool $reverse): void {
                $this->connection->clear();
                $fields = $reverse ? '{b.*}, {a.*}' : '{a.*}, {b.*}';
                $join = $inner ? 'INNER' : 'LEFT';
                $raw = new Doctrine_RawSql($this->connection);
                $raw->parseDqlQuery("SELECT $fields FROM property_query_items a $join JOIN property_query_child b"
                    . ' ON b.item_id = a.id AND b.id >= ? WHERE a.id >= ? ORDER BY a.id, b.id');
                $raw->addComponent('a', 'PropertyQueryItem parentItem');
                $raw->addComponent('b', 'parentItem.Children child');
                $params = [$childMin, $minimum];

                $dql = Doctrine_Query::create($this->connection)->parseDqlQuery(
                    "FROM PropertyQueryItem i $join JOIN i.Children c WITH c.id >= ? WHERE i.id >= ? ORDER BY i.id, c.id",
                );
                $expected = [];
                foreach (self::STORED_IDS as $id) {
                    $children = self::childrenById($id, $childMin);
                    if ($id >= $minimum && (!$inner || $children !== [])) {
                        $expected[] = ['id' => $id, 'Children' => array_values($children)];
                    }
                }
                self::assertSame($expected, $dql->fetchArray($params));
                self::assertSame(count($expected), $raw->count($params));
                self::assertSame($expected, $raw->execute($params, Doctrine_Core::HYDRATE_ARRAY));
                $records = $raw->execute($params, Doctrine_Core::HYDRATE_RECORD);
                self::assertInstanceOf(Doctrine_Collection::class, $records);
                self::assertSame($expected, $records->toArray());
            });
    }

    public function testGroupedPagesKeepHavingButIgnoreLimitsWhenCounting(): void
    {
        $this->forAll(Generators::choose(0, 6), Generators::choose(0, 4), Generators::choose(1, 4), Generators::choose(0, 5))
            ->then(function (int $minimum, int $required, int $limit, int $offset): void {
                $ids = array_filter(self::STORED_IDS, static fn(int $id): bool
                    => $id >= $minimum && count(self::childrenById($id)) >= $required);
                $query = new Doctrine_RawSql($this->connection);
                $query->parseDqlQuery('SELECT {a.id} FROM property_query_items a LEFT JOIN property_query_child b ON b.item_id = a.id'
                    . " WHERE a.id >= ? GROUP BY a.id HAVING COUNT(b.id) >= $required ORDER BY a.id LIMIT $limit OFFSET $offset");
                $query->addComponent('a', 'PropertyQueryItem');
                self::assertSame(count($ids), $query->count([$minimum]));
                $rows = $query->execute([$minimum], Doctrine_Core::HYDRATE_ARRAY);
                self::assertSame(array_slice($ids, $offset, $limit), Doctrine_TestDatabase::resultColumn($rows, 'id'));
            });
    }
}
