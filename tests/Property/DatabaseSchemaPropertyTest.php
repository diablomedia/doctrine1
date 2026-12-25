<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class DatabaseSchemaPropertyTest extends WritePropertyTestBase
{
    public function prepareTables(): void
    {
        $this->tables = [];
        parent::prepareTables();
    }

    public function prepareData(): void {}

    // MySQL DDL commits implicitly, so each example owns its table.
    private function withTable(array $columns, callable $check): void
    {
        $this->conn->export->createTable('spec_item', $columns);
        try {
            $check();
        } finally {
            $this->conn->export->dropTable('spec_item');
        }
    }

    public function testCreatedColumnsRetainTheirDimensionsAndDefaults(): void
    {
        $this->limitTo(15);
        $this->forAll(DoctrineGenerators::schema(), Generators::bool())->then(function (array $schema, bool $required): void {
            $columns = $schema['SpecItem']['columns'];
            unset($columns['item_code']['name']);
            $columns['item_code']['notnull'] = $required;
            $this->withTable($columns, function () use ($columns, $required): void {
                $actual = $this->conn->import->listTableColumns('spec_item');
                self::assertSame(array_keys($columns), array_keys($actual));
                self::assertTrue($actual['id']['primary']);
                self::assertSame($required, $actual['item_code']['notnull']);
                self::assertSame('VARCHAR(' . $columns['item_code']['length'] . ')', strtoupper($actual['item_code']['ntype']));
                self::assertSame('DECIMAL(10,' . $columns['amount']['scale'] . ')', strtoupper($actual['amount']['ntype']));
                $this->conn->execute('INSERT INTO spec_item (id) VALUES (1)');
                // Doctrine normalizes an empty default on nullable columns to SQL NULL.
                $default = $columns['item_code']['default'];
                self::assertSame([!$required && $default === '' ? null : $default], $this->conn->fetchColumn('SELECT item_code FROM spec_item'));
            });
        });
    }

    public function testAddingAColumnPreservesExistingRowsAndAppliesDefaultsToNewRows(): void
    {
        $this->limitTo(12);
        $this->forAll(DoctrineGenerators::schema())->then(function (array $schema): void {
            $columns = $schema['SpecItem']['columns'];
            $column = $columns['item_code'];
            unset($column['name']);
            $changes = ['add' => ['item_code' => $column + ['notnull' => true]]];
            $this->withTable(['id' => $columns['id']], function () use ($changes, $column): void {
                $this->conn->execute('INSERT INTO spec_item (id) VALUES (1)');
                $this->conn->export->alterTable('spec_item', $changes, true);
                self::assertSame(['id'], array_keys($this->conn->import->listTableColumns('spec_item')));
                $this->conn->export->alterTable('spec_item', $changes);
                $this->conn->execute('INSERT INTO spec_item (id) VALUES (2)');
                $this->conn->execute('INSERT INTO spec_item (id, item_code) VALUES (3, ?)', ['override']);
                self::assertSame(
                    [$column['default'], $column['default'], 'override'],
                    $this->conn->fetchColumn('SELECT item_code FROM spec_item ORDER BY id'),
                );
            });
        });
    }

    public function testQuotedReservedColumnNamesRoundTrip(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);
        $this->limitTo(12);
        $this->forAll(Generators::elements('select', 'from', 'order', 'group', 'where', 'limit'), DoctrineGenerators::paddedInteger())
            ->then(function (string $name, string $value): void {
                $this->withTable([$name => ['type' => 'string', 'length' => 32]], function () use ($name, $value): void {
                    $column = $this->conn->quoteIdentifier($name);
                    $this->conn->execute("INSERT INTO spec_item ($column) VALUES (?)", [$value]);
                    self::assertSame([$name], array_keys($this->conn->import->listTableColumns('spec_item')));
                    self::assertSame([$value], $this->conn->fetchColumn("SELECT $column FROM spec_item"));
                });
            });
    }

    public function testQuotedAliasesPreserveSpacesAndIdentifierDelimiters(): void
    {
        $this->forAll(DoctrineGenerators::fieldStem(), Generators::elements(' ', '"', '`', '""', '``'), DoctrineGenerators::boundText())
            ->withMaxSize(10)->then(function (string $stem, string $separator, string $value): void {
                $name = $stem . $separator . 'label';
                $alias = $this->conn->quoteIdentifier($name, false);
                self::assertSame(
                    [$name => $value, 'control' => 'fixed'],
                    $this->conn->fetchRow("SELECT ? AS $alias, ? AS control", [$value, 'fixed']),
                );
            });
    }

    public function testCompositeUniquenessAppliesOnlyToCompleteRepeatedPairs(): void
    {
        $this->withTable([
            'id' => ['type' => 'integer', 'primary' => true, 'autoincrement' => true],
            'item_id' => ['type' => 'integer'],
            'tag_id' => ['type' => 'integer'],
        ], function (): void {
            $this->conn->export->createIndex('spec_item', 'by_pair', ['type' => 'unique', 'fields' => ['item_id', 'tag_id']]);
            $pairs = [[0, 0], [0, 1], [1, 0], [1, 1], [null, 1], [0, null], [null, null]];
            $this->forAll(Generators::seq(Generators::elements($pairs)))->withMaxSize(12)
                ->then($this->isolated(function (array $attempts): void {
                    $accepted = [];
                    foreach ($attempts as $pair) {
                        $duplicate = !in_array(null, $pair, true) && in_array($pair, $accepted, true);
                        try {
                            $this->conn->execute('INSERT INTO spec_item (item_id, tag_id) VALUES (?, ?)', $pair);
                            self::assertFalse($duplicate);
                            $accepted[] = $pair;
                        } catch (Doctrine_Connection_Exception $error) {
                            self::assertTrue($duplicate, $error->getMessage());
                            self::assertSame(23000, $error->getCode());
                        }
                    }
                    $rows = $this->conn->fetchAssoc('SELECT item_id, tag_id FROM spec_item ORDER BY id');
                    self::assertSame($accepted, array_map('array_values', $rows));
                }));
        });
    }
}
