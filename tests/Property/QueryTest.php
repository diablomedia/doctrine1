<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class QueryTest extends TestCase
{
    use TestTrait;

    private const STORED_IDS = array(1, 3, 4, 6, 9);

    private Doctrine_Connection $connection;
    private Doctrine_Table $table;

    protected function setUp(): void
    {
        $this->connection = Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
        Doctrine_TestDatabase::prepareTables($this->connection, array());
        $this->table = $this->connection->getTable(PropertyQueryItem::class);
        $this->table->export();
        foreach (self::STORED_IDS as $id) {
            $this->connection->insert($this->table, array('id' => $id));
        }
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::getInstance()->closeConnection($this->connection);
    }

    private function orderedItems(): Doctrine_Query
    {
        return $this->table->createQuery('item')->orderBy('item.id ASC');
    }

    public function testWhereInAndWhereNotInPartitionTheStoredRows(): void
    {
        // An empty list intentionally omits the predicate in Doctrine 1.
        $id = Generators::choose(0, 10);
        $this->forAll($id, Generators::seq($id))->then(function (int $first, array $rest): void {
            $ids      = array($first, ...$rest);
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
            Generators::bool()
        )->then(function (int $minimum, int $offset, int $limit, bool $descending): void {
            $ids = array_filter(self::STORED_IDS, static fn (int $id): bool => $id >= $minimum);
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

                $ids     = array_filter(self::STORED_IDS, static fn (int $id): bool => $id >= $lower);
                $bounded = array_filter($ids, static fn (int $id): bool => $id <= $upper);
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
                    $this->connection->delete($this->table, array('id' => $removed));
                    $this->connection->insert($this->table, array('id' => $added));
                    $expected = array(...array_diff(self::STORED_IDS, array($removed)), $added);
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
                $expected = array_fill_keys(self::STORED_IDS, array());
                $this->connection->beginTransaction();
                try {
                    foreach ($parentIds as $index => $parentId) {
                        $id = $index + 1;
                        $this->connection->insert($children, array('id' => $id, 'item_id' => $parentId));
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

final class PropertyQueryItem extends Doctrine_Record
{
    public function setTableDefinition(): void
    {
        $this->setTableName('property_query_items');
        $this->hasColumn('id', 'integer', null, array('primary' => true));
    }

    public function setUp(): void
    {
        $this->hasMany('PropertyQueryChild as Children', array('local' => 'id', 'foreign' => 'item_id'));
    }
}

final class PropertyQueryChild extends Doctrine_Record
{
    public function setTableDefinition(): void
    {
        $this->hasColumn('id', 'integer', null, array('primary' => true));
        $this->hasColumn('item_id', 'integer');
    }
}
