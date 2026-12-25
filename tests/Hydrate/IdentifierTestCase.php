<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

#[\PHPUnit\Framework\Attributes\Group('core')]
final class Doctrine_Hydrate_IdentifierTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['mmrUser_B', 'mmrGroup_B', 'mmrGroupUser_B'];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $table = $this->conn->getTable(mmrUser_B::class);
        $this->conn->insert($table, ['id' => 'x', 'name' => 'first']);
        $this->conn->insert($table, ['id' => 'x ', 'name' => 'second']);
    }

    public function testSaveUpdatesOnlyTheSelectedId(): void
    {
        $table = $this->conn->getTable(mmrUser_B::class);
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_RTRIM);
        $record = $this->conn->queryOne('FROM mmrUser_B u WHERE u.id = ?', ['x ']);
        self::assertInstanceOf(mmrUser_B::class, $record);
        self::assertSame('second', $record->name);
        $record->name = 'edited';
        $record->save();

        // Check persistence without passing the result through the hydrator or identity map.
        $stored = $this->conn->fetchAll('SELECT id, name FROM ' . $table->getTableName() . ' ORDER BY id');
        self::assertSame(['x' => 'first', 'x ' => 'edited'], array_column($stored, 'name', 'id'));
    }

    public static function scenarios(): Generator
    {
        foreach (['none' => Doctrine_Core::PORTABILITY_NONE, 'rtrim' => Doctrine_Core::PORTABILITY_RTRIM, 'all' => Doctrine_Core::PORTABILITY_ALL] as $flag => $value) {
            foreach (['array' => Doctrine_Core::HYDRATE_ARRAY, 'record' => Doctrine_Core::HYDRATE_RECORD] as $kind => $mode) {
                foreach (['simple' => '', 'joined' => ' LEFT JOIN u.Group g'] as $query => $join) {
                    yield "$flag $kind $query" => [$value, $mode, $join];
                }
            }
        }
    }

    #[DataProvider('scenarios')]
    public function testHydrationPreservesDistinctTextKeys(int $portability, int $mode, string $join): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, $portability);
        $rows = $this->conn->query('FROM mmrUser_B u' . $join . ' ORDER BY u.id', [], $mode);
        $pairs = [];
        foreach ($rows as $row) {
            $pairs[] = [$row['id'], $row['name']];
        }

        self::assertSame([['x', 'first'], ['x ', 'second']], $pairs);
    }
}
