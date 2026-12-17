<?php

declare(strict_types=1);

final class IntegrityMapperTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';

    public function testAliasCollisionKeepsRootAndNumbersTheRelatedTable(): void
    {
        $table = $this->conn->getTable(Entity::class);
        $table->getRelations();
        // This legacy mapper expects a manager extension that supplies delete actions.
        $manager = new class ($this->conn) extends Doctrine_Manager {
            public function __construct(private Doctrine_Connection $connection) {}

            public function getDeleteActions(string $component): array
            {
                return ['Email' => 'SET NULL'];
            }

            public function getConnectionForComponent($componentName): Doctrine_Connection
            {
                return $this->connection;
            }

            public function install(Doctrine_Manager $manager): void
            {
                self::$_instance = $manager;
            }
        };
        $aliases = ['e' => 'Entity'];
        $fields = 'e.id';
        $indexes = [];
        $components = ['Entity'];
        $manager->install($manager);
        try {
            (new Doctrine_IntegrityMapper())->buildIntegrityRelations($table, $aliases, $fields, $indexes, $components);
        } finally {
            $manager->install($this->manager);
        }

        self::assertSame(['e' => 'Entity', 'e2' => 'Email'], $aliases);
        self::assertSame('e.id, e2.email_id, e2.id', $fields);
    }
}
