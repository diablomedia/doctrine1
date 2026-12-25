<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class BulkWritePropertyTest extends WritePropertyTestBase
{
    // Users and groups share a table. Both types appear on each side of the range filters.
    private const ROWS = [
        ['id' => 1, 'type' => 0, 'name' => 'Ada', 'updated' => 0],
        ['id' => 2, 'type' => 1, 'name' => 'Ada', 'updated' => 0],
        ['id' => 4, 'type' => 1, 'name' => 'Ben', 'updated' => 1],
        ['id' => 5, 'type' => 0, 'name' => 'Ben', 'updated' => 1],
        ['id' => 7, 'type' => 0, 'name' => 'Cam', 'updated' => 2],
        ['id' => 8, 'type' => 1, 'name' => 'Cam', 'updated' => 2],
    ];

    public function prepareData(): void
    {
        $table = $this->conn->getTable(Entity::class);
        foreach (self::ROWS as $row) {
            $this->conn->insert($table, $row);
        }
    }

    private function storedRows(): array
    {
        return $this->conn->fetchAll('SELECT id, type, name, updated FROM entity ORDER BY id');
    }

    public function testBulkUpdatesBindAssignmentsAndRespectGroupedFilters(): void
    {
        $this->forAll(
            Generators::choose(0, 1),
            Generators::choose(0, 9),
            Generators::choose(0, 9),
            Generators::elements('Ada', 'Ben', 'Cam', 'missing'),
            Generators::elements("O'Neil", '0', '', '00'),
            Generators::choose(1, 5),
        )->then($this->isolated(function (int $type, int $lower, int $upper, string $match, string $name, int $delta): void {
            $expected = self::ROWS;
            $count = 0;
            foreach (self::ROWS as $index => $row) {
                if ($row['type'] === $type && ($row['id'] < $lower || $row['name'] === $match) && $row['id'] <= $upper) {
                    $expected[$index]['name'] = $name;
                    $expected[$index]['updated'] += $delta;
                    ++$count;
                }
            }
            $model = $type === 0 ? User::class : Group::class;
            $query = Doctrine_Query::create($this->conn)->update("$model e")
                ->set('e.name', '?', $name)->set('e.updated', 'e.updated + ?', $delta)
                ->where('(e.id < ? OR e.name = ?)', [$lower, $match])->andWhere('e.id <= ?', $upper);
            self::assertSame($count, $query->execute());
            self::assertSame($expected, $this->storedRows());
        }));
    }

    public function testBulkDeletesRespectInclusionExclusionAndSubclass(): void
    {
        $id = Generators::elements([1, 2, 4, 5, 7, 8, 99]);
        $this->forAll(Generators::choose(0, 1), $id, Generators::seq($id), $id)->withMaxSize(12)
            ->then($this->isolated(function (int $type, int $first, array $rest, int $keep): void {
                $ids = [$first, ...$rest, $first];
                $remaining = array_filter(self::ROWS, static fn(array $row): bool
                    => $row['type'] !== $type || !in_array($row['id'], $ids, true) || $row['id'] === $keep);
                $model = $type === 0 ? User::class : Group::class;
                $query = Doctrine_Query::create($this->conn)->delete("$model e")
                    ->whereIn('e.id', $ids)->andWhereNotIn('e.id', [$keep]);
                self::assertSame(count(self::ROWS) - count($remaining), $query->execute());
                self::assertSame(array_values($remaining), $this->storedRows());
                self::assertSame(0, $query->execute());
                self::assertSame(array_values($remaining), $this->storedRows());
            }));
    }
}
