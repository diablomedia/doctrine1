<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class SqlBindingPropertyTest extends WritePropertyTestBase
{
    public function prepareData(): void
    {
        $this->conn->insert($this->conn->getTable(Entity::class), ['id' => 2, 'name' => 'control']);
    }

    // Check the statement before PDO receives it, including any unexpected direct execution.
    private function executeBound(string $sql, array $params, callable $execute): mixed
    {
        $listener = $this->conn->getListener();
        self::assertNotNull($listener);
        $expected = ['prePrepare', 'preStmtExecute'];
        $guard = new PropertyRecordListener(static function (string $hook, Doctrine_Event $event) use (&$expected, $sql, $params): void {
            if (!in_array($hook, ['prePrepare', 'preStmtExecute', 'preExec', 'preQuery'], true)) {
                return;
            }
            self::assertSame(array_shift($expected), $hook, 'Expected one prepared statement.');
            self::assertSame($sql, $event->getQuery(), 'Bound values must not change the SQL template.');
            if ($hook === 'preStmtExecute') {
                self::assertSame($params, $event->getParams());
            }
        });

        $this->conn->setListener($guard);
        try {
            $result = $execute();
            self::assertSame([], $expected);
            return $result;
        } finally {
            $this->conn->setListener($listener);
        }
    }

    private function insertName(string $name): void
    {
        $this->executeBound(
            'INSERT INTO entity (id, name) VALUES (?, ?)',
            [1, $name],
            fn() => $this->conn->insert($this->conn->getTable(Entity::class), ['id' => 1, 'name' => $name]),
        );
    }

    public function testEveryDelimiterCaseRoundTripsAsOneBoundValue(): void
    {
        // Run the entire corpus on every seed, in addition to the randomized combinations.
        $sql = 'SELECT ? AS bound_value, ? AS control_value';
        foreach (DoctrineGenerators::SQL_DELIMITER_CASES as $value) {
            $params = [$value, 'control'];
            $row = $this->executeBound($sql, $params, fn() => $this->conn->fetchRow($sql, $params));
            self::assertSame(['bound_value' => $value, 'control_value' => 'control'], $row);
        }
    }

    public function testConnectionWritesKeepValuesSeparateFromSql(): void
    {
        $table = $this->conn->getTable(Entity::class);
        $this->forAll(DoctrineGenerators::boundText(), DoctrineGenerators::boundText())->withMaxSize(10)
            ->then($this->isolated(function (string $name, string $replacement) use ($table): void {
                $select = 'SELECT name FROM entity ORDER BY id';
                $this->insertName($name);
                self::assertSame([$name, 'control'], $this->conn->fetchColumn($select));

                $this->executeBound(
                    'UPDATE entity SET name = ? WHERE id = ?',
                    [$replacement, 1],
                    fn() => $this->conn->update($table, ['name' => $replacement], ['id' => 1]),
                );
                self::assertSame([$replacement, 'control'], $this->conn->fetchColumn($select));

                $this->executeBound(
                    'DELETE FROM entity WHERE id = ? AND name = ?',
                    [1, $replacement],
                    fn() => $this->conn->delete($table, ['id' => 1, 'name' => $replacement]),
                );
                self::assertSame(['control'], $this->conn->fetchColumn($select));
            }));
    }

    public function testNumericStringsRetainPaddingWhenIntegersAreBoundAlongsideThem(): void
    {
        $this->forAll(Generators::choose(0, 9999), Generators::choose(1, 6))
            ->then(function (int $number, int $padding): void {
                $code = str_repeat('0', $padding) . $number;
                $row = $this->conn->fetchRow(
                    'SELECT ? + 1 AS successor, ? AS code, ? AS missing, ? AS original',
                    [$number, $code, null, $number],
                );
                self::assertSame((string) $number, $row['original']);
                self::assertSame($number + 1, (int) $row['successor']);
                self::assertSame($code, $row['code']);
                self::assertNull($row['missing']);
            });
    }

    public function testDefaultHydrationPreservesTrailingWhitespace(): void
    {
        $this->forAll(Generators::elements([' ', "\t", "\n", "\r\n"]), Generators::choose(1, 6))
            ->then($this->isolated(function (string $suffix, int $count): void {
                $value = ' padded' . str_repeat($suffix, $count);
                $this->insertName($value);
                $rows = $this->conn->query('FROM Entity e WHERE e.id = 1', [], Doctrine_Core::HYDRATE_ARRAY);
                self::assertSame($value, $rows[0]['name']);
            }));
    }

    public function testRebindingNamedParametersKeepsTheCompiledQueryUnchanged(): void
    {
        $this->forAll(DoctrineGenerators::boundText())->withMaxSize(12)
            ->then($this->isolated(function (string $name): void {
                $this->insertName($name);
                $query = Doctrine_Query::create($this->conn)->select('e.id, e.name')->from('Entity e')
                    ->where('e.name = :name AND e.id = :id');
                $sql = $query->getSqlQuery();
                self::assertIsString($sql);
                foreach ([[1, $name], [2, 'control'], [1, $name]] as [$id, $value]) {
                    $params = ['id' => $id, 'name' => $value];
                    $rows = $this->executeBound($sql, $params, fn() => $query->fetchArray($params));
                    self::assertSame([['id' => $id, 'name' => $value]], $rows);
                }
            }));
    }

    public function testWhereInBindsOneParameterPerValueBetweenScalarFilters(): void
    {
        $this->forAll(DoctrineGenerators::boundText(), Generators::choose(1, 5), Generators::bool())->withMaxSize(10)
            ->then($this->isolated(function (string $text, int $size, bool $exclude): void {
                $names = [];
                for ($i = 0; $i < $size; ++$i) {
                    $names[] = "$i:$text";
                }
                $this->insertName($names[0]);
                $names[] = $names[0];
                $build = fn(array $values): Doctrine_Query => Doctrine_Query::create($this->conn)
                    ->select('e.id')->from('Entity e')->where('e.id > ?', 0)
                    ->andWhereIn('e.name', $values, $exclude)->andWhere('e.id < ?', 3);
                $sql = $build(array_fill(0, count($names), 'sample'))->getSqlQuery();
                self::assertIsString($sql);
                self::assertSame(count($names) + 2, substr_count($sql, '?'));
                $rows = $this->executeBound($sql, [0, ...$names, 3], fn() => $build($names)->fetchArray());
                self::assertSame([['id' => $exclude ? 2 : 1]], $rows);
            }));
    }

    public function testRebindingAnArrayResizesOnlyThePlaceholderList(): void
    {
        $this->forAll(DoctrineGenerators::boundText(), Generators::choose(1, 6))->withMaxSize(10)
            ->then($this->isolated(function (string $text, int $size): void {
                $name = 'item:' . $text;
                $other = 'other:' . $text;
                $this->insertName($name);
                $query = Doctrine_Query::create($this->conn)->select('e.id')->from('Entity e')
                    ->where('e.name IN ? AND e.id = ?');
                $long = array_fill(0, $size, $other);
                foreach ([[$other], [...$long, $name], $long, [$name]] as $values) {
                    $slots = implode(', ', array_fill(0, count($values), '?'));
                    $sql = "SELECT e.id AS e__id FROM entity e WHERE (e.name IN ($slots) AND e.id = ?)";
                    $rows = $this->executeBound($sql, [...$values, 1], fn() => $query->fetchArray([$values, 1]));
                    self::assertSame(in_array($name, $values, true) ? [['id' => 1]] : [], $rows);
                }
            }));
    }

    public function testDqlUpdateBindsAssignmentsBeforeFilters(): void
    {
        $this->forAll(DoctrineGenerators::boundText(), DoctrineGenerators::boundText())->withMaxSize(10)
            ->then($this->isolated(function (string $name, string $replacement): void {
                $this->insertName($name);
                $query = Doctrine_Query::create($this->conn)->update('Entity e')
                    ->set('e.name', '?', $replacement)->where('e.id = ?', 1)->andWhere('e.name = ?', $name);
                $this->executeBound(
                    'UPDATE entity SET name = ? WHERE (id = ? AND name = ?)',
                    [$replacement, 1, $name],
                    fn() => $query->execute(),
                );
                self::assertSame([$replacement, 'control'], $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
            }));
    }

    public function testRawSqlHydratesTheOriginalBoundText(): void
    {
        $this->forAll(DoctrineGenerators::boundText())->withMaxSize(12)
            ->then($this->isolated(function (string $name): void {
                $this->insertName($name);
                $query = new Doctrine_RawSql($this->conn);
                $query->parseDqlQuery('SELECT {e.id}, {e.name} FROM entity e WHERE e.name = ? AND e.id = ?');
                $query->addComponent('e', Entity::class);
                $params = [$name, 1];
                $rows = $this->executeBound(
                    $query->getSqlQuery(),
                    $params,
                    fn() => $query->execute($params, Doctrine_Core::HYDRATE_ARRAY),
                );
                self::assertSame([['id' => 1, 'name' => $name]], $rows);
            }));
    }
}
