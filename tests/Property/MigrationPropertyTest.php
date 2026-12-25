<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class MigrationPropertyTest extends Doctrine_UnitTestCase
{
    use TestTrait;

    protected const MOCK_DRIVER = 'Sqlite';

    private int $example = 0;

    private function diff(array $from, array $to, Doctrine_Migration $migration): Doctrine_Migration_Diff
    {
        // Each comparison loads new PHP classes. Preserve physical names across both schemas.
        $prefix = 'Change' . ++$this->example;
        $dir = $this->fixtureDirectory();
        foreach (['from' => $from, 'to' => $to] as $name => $schema) {
            $models = [$prefix . 'SpecOwner' => $schema['SpecOwner']];
            if (isset($schema['SpecItem'])) {
                $schema['SpecItem']['relations']['Owner']['class'] = $prefix . 'SpecOwner';
                $models[$prefix . 'SpecItem'] = $schema['SpecItem'];
            }
            Doctrine_Parser::dump($models, 'yml', "$dir/$name.yml");
        }
        $diff = new Doctrine_Migration_Diff("$dir/from.yml", "$dir/to.yml", $migration);
        $diff->setTmpPath($dir);
        return $diff;
    }

    private function changes(array $from, array $to): array
    {
        return array_filter($this->diff($from, $to, new Doctrine_Migration())->generateChanges());
    }

    public function testIdenticalSchemasAndReorderedColumnsProduceNoChanges(): void
    {
        $this->limitTo(20);
        $this->forAll(DoctrineGenerators::schema(), Generators::bool())->then(function (array $schema, bool $reverse): void {
            $target = $schema;
            if ($reverse) {
                $target['SpecItem']['columns'] = array_reverse($schema['SpecItem']['columns'], true);
            }
            self::assertSame([], $this->changes($schema, $target));
        });
    }

    public function testCreatingAndDroppingATablePreservesItsKeysAndOptions(): void
    {
        $this->limitTo(20);
        $this->forAll(DoctrineGenerators::schema(), Generators::elements('CASCADE', 'SET NULL', 'RESTRICT'))
            ->then(function (array $schema, string $onDelete): void {
                $schema['SpecItem']['relations']['Owner']['onDelete'] = $onDelete;
                $schema['SpecItem']['options'] = ['type' => 'InnoDB', 'charset' => 'utf8mb4', 'collate' => 'utf8mb4_bin'];
                $base = ['SpecOwner' => $schema['SpecOwner']];
                $up = $this->changes($base, $schema);
                $down = $this->changes($schema, $base);
                self::assertSame(['spec_item'], array_keys($up['created_tables']));
                self::assertSame($up['created_tables'], $down['dropped_tables']);
                self::assertSame($up['created_foreign_keys'], $down['dropped_foreign_keys']);
                $table = $up['created_tables']['spec_item'];
                self::assertSame(array_keys($schema['SpecItem']['columns']), array_keys($table['columns']));
                $options = $table['options'];
                foreach ($schema['SpecItem']['options'] as $key => $value) {
                    self::assertSame($value, $options[$key]);
                }
                self::assertSame(['id'], $options['primary']);
                self::assertSame(['item_code', 'spec_owner_id'], $options['indexes']['by_code']['fields']);
                self::assertSame($up['created_foreign_keys']['spec_item'], $options['foreignKeys']);
                self::assertCount(1, $options['foreignKeys']);
                foreach ($options['foreignKeys'] as $foreignKey) {
                    self::assertIsArray($foreignKey);
                    self::assertSame('spec_owner_id', $foreignKey['local']);
                    self::assertSame('spec_owner', $foreignKey['foreignTable']);
                    self::assertSame('id', $foreignKey['foreign']);
                    self::assertSame($onDelete, $foreignKey['onDelete']);
                }
            });
    }

    public function testAddingAndRemovingAColumnAreInverseChanges(): void
    {
        $this->limitTo(20);
        $this->forAll(DoctrineGenerators::schema())->then(function (array $schema): void {
            $smaller = $schema;
            unset($smaller['SpecItem']['columns']['amount']);
            $column = $schema['SpecItem']['columns']['amount'];
            $expected = ['spec_item' => ['amount' => [
                'type' => 'decimal', 'length' => '10', 'scale' => (string) $column['scale'],
            ]]];
            self::assertSame(['created_columns' => $expected], $this->changes($smaller, $schema));
            self::assertSame(['dropped_columns' => $expected], $this->changes($schema, $smaller));
        });
    }

    public function testResizingAColumnChangesOnlyItsDefinition(): void
    {
        $this->limitTo(20);
        $this->forAll(DoctrineGenerators::schema(), Generators::choose(1, 12))->then(function (array $schema, int $extra): void {
            $larger = $schema;
            $larger['SpecOwner']['columns']['label']['length'] += $extra;
            foreach ([[$schema, $larger], [$larger, $schema]] as [$from, $to]) {
                $column = $to['SpecOwner']['columns']['label'];
                $column['length'] = (string) $column['length'];
                self::assertSame(['changed_columns' => ['spec_owner' => ['label' => $column]]], $this->changes($from, $to));
            }
        });
    }

    public function testAddingAndDroppingAnIndexPreservesPhysicalColumnOrder(): void
    {
        $this->limitTo(20);
        $this->forAll(DoctrineGenerators::schema())->then(function (array $schema): void {
            $without = $schema;
            unset($without['SpecItem']['indexes']);
            $index = $schema['SpecItem']['indexes']['by_code'];
            $index['fields'] = ['item_code', 'spec_owner_id'];
            $expected = ['spec_item' => ['by_code' => $index]];
            self::assertSame(['created_indexes' => $expected], $this->changes($without, $schema));
            self::assertSame(['dropped_indexes' => $expected], $this->changes($schema, $without));
        });
    }

    public function testGeneratedMigrationQueuesTheColumnAndItsInverse(): void
    {
        $this->limitTo(20);
        $migration = new Doctrine_Migration($this->fixtureDirectory());
        $this->forAll(DoctrineGenerators::schema())->then(function (array $schema) use ($migration): void {
            $target = $schema;
            $column = $schema['SpecItem']['columns']['item_code'];
            unset($column['name']);
            $target['SpecOwner']['columns']['external_code'] = $column;
            $version = $migration->getNextMigrationClassVersion();
            $this->diff($schema, $target, $migration)->generateMigrationClasses();
            foreach (['up' => 'created_column', 'down' => 'dropped_column'] as $method => $action) {
                $step = $migration->getMigrationClass($version);
                self::assertTrue(method_exists($step, $method));
                $step->$method();
                self::assertSame(1, $step->getNumChanges());
                [[$operation, $data]] = $step->getChanges();
                self::assertSame($action, $operation);
                self::assertSame('spec_owner', $data['tableName']);
                self::assertSame('external_code', $data['columnName']);
                if ($method === 'up') {
                    self::assertSame('string', $data['type']);
                    self::assertSame($column['length'], (int) $data['length']);
                    self::assertSame($column['default'], $data['default']);
                }
            }
        });
    }
}
