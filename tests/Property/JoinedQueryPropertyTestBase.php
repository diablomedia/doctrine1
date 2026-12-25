<?php

declare(strict_types=1);

abstract class JoinedQueryPropertyTestBase extends QueryPropertyTestBase
{
    // Interleave siblings and leave two parents empty so joined rows differ from parent rows.
    protected const CHILDREN = [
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

    protected static function childrenById(int $parent, int $minimum = 0): array
    {
        $rows = array_filter(self::CHILDREN, static fn(array $row): bool => $row['item_id'] === $parent && $row['id'] >= $minimum);
        return array_column($rows, null, 'id');
    }
}
