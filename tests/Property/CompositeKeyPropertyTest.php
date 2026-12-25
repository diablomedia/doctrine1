<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class CompositeKeyPropertyTest extends WritePropertyTestBase
{
    // Include zero and pairs such as (1, 11) and (11, 1) that collide if concatenated.
    private const KEYS = [0, 1, 11];

    private Doctrine_Table $links;
    private array $rows = [];

    public function prepareTables(): void
    {
        $this->links = $this->conn->getTable(CPK_Association::class);
        $this->links->setColumn('weight', 'integer');
        $this->tables = [CPK_Association::class];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        foreach (self::KEYS as $left) {
            foreach (self::KEYS as $right) {
                $row = ['test1_id' => $left, 'test2_id' => $right, 'weight' => count($this->rows)];
                $this->conn->insert($this->links, $row);
                $this->rows["$left:$right"] = $row;
            }
        }
    }

    public function testRawSqlCountsWholeKeysAndHydratesOmittedIdentifiers(): void
    {
        $this->forAll(Generators::choose(0, 9), Generators::choose(0, 9))
            ->then(function (int $minimum, int $maximum): void {
                $range = array_filter($this->rows, static fn(array $row): bool
                    => $row['weight'] >= $minimum && $row['weight'] <= $maximum);
                $raw = new Doctrine_RawSql($this->conn);
                $raw->parseDqlQuery('SELECT {a.weight} FROM ' . $this->links->getTableName()
                    . ' a WHERE a.weight >= ? AND a.weight <= ? ORDER BY a.weight');
                $raw->addComponent('a', CPK_Association::class);
                $params = [$minimum, $maximum];
                self::assertSame(count($range), $raw->count($params));
                $rows = $raw->execute($params, Doctrine_Core::HYDRATE_ARRAY);
                self::assertIsArray($rows);
                foreach (['test1_id', 'test2_id', 'weight'] as $field) {
                    self::assertSame(array_column($range, $field), array_column($rows, $field));
                }
            });
    }

    public function testIdentityMapDistinguishesPairsWithSharedComponents(): void
    {
        $key = Generators::elements(self::KEYS);
        $this->forAll($key, $key, $key, $key)->then(function (int $a, int $b, int $c, int $d): void {
            $first = $this->links->find([$a, $b]);
            $second = $this->links->find([$c, $d]);
            self::assertInstanceOf(CPK_Association::class, $first);
            self::assertInstanceOf(CPK_Association::class, $second);
            self::assertSame([$a, $b] === [$c, $d], $first === $second);
            self::assertSame($first, $this->links->find([$a, $b]));
            self::assertSame($this->rows["$a:$b"], $first->toArray());
            self::assertSame($this->rows["$c:$d"], $second->toArray());
        });
    }

    public function testEditsAndDeletesAffectExactlyOnePair(): void
    {
        $operations = DoctrineGenerators::operations(['update', 'delete'], self::KEYS, self::KEYS);
        $this->forAll($operations)->withMaxSize(16)->then($this->isolated(function (array $steps): void {
            $expected = $this->rows;
            $history = json_encode($steps, JSON_THROW_ON_ERROR);
            $sql = 'SELECT test1_id, test2_id, weight FROM ' . $this->links->getTableName() . ' ORDER BY test1_id, test2_id';
            foreach ($steps as $step => [$action, $left, $right]) {
                $context = "Step $step in $history";
                $key = "$left:$right";
                $record = $this->links->find([$left, $right]);
                if (!isset($expected[$key])) {
                    self::assertFalse($record, $context);
                    continue;
                }
                self::assertInstanceOf(CPK_Association::class, $record, $context);
                self::assertSame(['test1_id' => $left, 'test2_id' => $right], $record->identifier(), $context);
                if ($action === 'delete') {
                    $record->delete();
                    unset($expected[$key]);
                } else {
                    $expected[$key]['weight'] += 10;
                    $record->set('weight', $expected[$key]['weight']);
                    $record->save();
                }
                self::assertSame(array_values($expected), $this->conn->fetchAll($sql), $context);
                self::assertSame($expected[$key] ?? false, $this->links->find([$left, $right], Doctrine_Core::HYDRATE_ARRAY), $context);
            }
        }));
    }
}
