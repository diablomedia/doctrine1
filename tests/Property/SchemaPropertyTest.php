<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class SchemaPropertyTest extends Doctrine_UnitTestCase
{
    use TestTrait;

    protected const MOCK_DRIVER = 'Sqlite';

    private int $example = 0;

    private function yaml(array $schema): string
    {
        $yaml = Doctrine_Parser::dump($schema, 'yml');
        self::assertIsString($yaml);
        return $yaml;
    }

    public function testShortAndExpandedColumnDeclarationsAgree(): void
    {
        $this->forAll(DoctrineGenerators::schema())->then(function (array $schema): void {
            $expanded = (new Doctrine_Import_Schema())->buildSchema($this->yaml($schema), 'yml');
            $length = $schema['SpecOwner']['columns']['label']['length'];
            $scale = $schema['SpecItem']['columns']['amount']['scale'];
            $schema['SpecOwner']['columns']['label'] = "string($length)";
            $schema['SpecItem']['columns']['amount'] = "decimal(10,$scale)";
            $short = (new Doctrine_Import_Schema())->buildSchema($this->yaml($schema), 'yml');
            // Shorthand dimensions are parsed from text.
            foreach ([['SpecOwner', 'label'], ['SpecItem', 'amount']] as [$model, $field]) {
                $column = $short[$model]['columns'][$field];
                $column['length'] = (int) $column['length'];
                if (isset($column['scale'])) {
                    $column['scale'] = (int) $column['scale'];
                }
                self::assertEquals($expanded[$model]['columns'][$field], $column);
            }
        });
    }

    public function testUnknownOptionsIdentifyTheOffendingModelOrColumn(): void
    {
        $this->forAll(DoctrineGenerators::schema(), Generators::bool(), DoctrineGenerators::paddedInteger())
            ->then(function (array $schema, bool $column, string $suffix): void {
                $option = 'unknown_' . $suffix;
                if ($column) {
                    $schema['SpecOwner']['columns']['label'][$option] = true;
                    $path = 'SpecOwner->columns->label';
                } else {
                    $schema['SpecItem'][$option] = true;
                    $path = 'SpecItem';
                }
                try {
                    (new Doctrine_Import_Schema())->buildSchema($this->yaml($schema), 'yml');
                    self::fail('The importer silently accepted an unknown option.');
                } catch (Doctrine_Import_Exception $error) {
                    self::assertStringContainsString($option, $error->getMessage());
                    self::assertStringContainsString($path, $error->getMessage());
                }
            });
    }

    public function testRelationDetectionUsesTheReferencedKeyAndRequiresAMatchingModel(): void
    {
        $this->forAll(DoctrineGenerators::schema(), Generators::bool())->then(function (array $schema, bool $detect): void {
            unset($schema['SpecItem']['relations']);
            $schema['SpecItem']['detect_relations'] = $detect;
            $schema['SpecItem']['columns']['spec_owner_id'] = 'integer(1)';
            $schema['SpecItem']['columns']['unrelated_id'] = 'integer(4)';
            $definitions = (new Doctrine_Import_Schema())->buildSchema($this->yaml($schema), 'yml');
            $item = $definitions['SpecItem'];
            self::assertSame($detect ? ['SpecOwner'] : [], array_keys($item['relations']));
            $width = $detect ? $schema['SpecOwner']['columns']['id']['length'] : 1;
            self::assertSame($width, (int) $item['columns']['spec_owner_id']['length']);
            if ($detect) {
                self::assertSame('spec_owner_id', $item['relations']['SpecOwner']['local']);
                self::assertSame('id', $item['relations']['SpecOwner']['foreign']);
            }
        });
    }

    public function testInverseRelationsSwapKeysRegardlessOfDeclarationOrder(): void
    {
        $this->forAll(DoctrineGenerators::schema(), Generators::bool())->then(function (array $schema, bool $one): void {
            $schema['SpecItem']['relations']['Owner']['foreignType'] = $one ? 'one' : 'many';
            $alias = $schema['SpecItem']['relations']['Owner']['foreignAlias'];
            foreach ([$schema, array_reverse($schema, true)] as $input) {
                $models = (new Doctrine_Import_Schema())->buildSchema($this->yaml($input), 'yml');
                $owner = $models['SpecItem']['relations']['Owner'];
                $inverse = $models['SpecOwner']['relations'][$alias];
                self::assertSame('SpecItem', $inverse['class']);
                self::assertSame('Owner', $inverse['foreignAlias']);
                self::assertSame($owner['foreign'], $inverse['local']);
                self::assertSame($owner['local'], $inverse['foreign']);
                self::assertSame($one ? Doctrine_Relation::ONE : Doctrine_Relation::MANY, $inverse['type']);
            }
        });
    }

    // Generated classes cannot be unloaded, even between shrinking attempts.
    private function generate(array $schema): string
    {
        $prefix = 'Trial' . ++$this->example;
        $path = $this->fixtureDirectory() . '/' . $prefix;
        $import = new Doctrine_Import_Schema();
        $import->setOptions(['classPrefix' => $prefix, 'generateBaseClasses' => false]);
        $import->importSchema($this->yaml($schema), 'yml', $path);
        $models = Doctrine_Core::loadModels($path, Doctrine_Core::MODEL_LOADING_AGGRESSIVE);
        self::assertEqualsCanonicalizing([$prefix . 'SpecOwner', $prefix . 'SpecItem'], array_values($models));
        return $prefix;
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testGeneratedModelsPreserveDefaultsAliasesIndexesAndRelationships(): void
    {
        $this->limitTo(25);
        $this->forAll(DoctrineGenerators::schema())->then(function (array $schema): void {
            $prefix = $this->generate($schema);
            $item = $this->conn->getTable($prefix . 'SpecItem');
            $owner = $this->conn->getTable($prefix . 'SpecOwner');
            $definition = $schema['SpecItem'];
            $index = $definition['indexes']['by_code'];
            $alias = $index['fields'][0];
            self::assertSame('spec_item', $item->getTableName());
            self::assertSame(['id'], $item->getIdentifierColumnNames());
            self::assertSame($alias, $item->getFieldName('item_code'));
            self::assertSame('item_code', $item->getColumnName($alias));
            self::assertSame($definition['columns']['item_code']['default'], $item->create()->get($alias));
            $generatedIndex = $item->getIndex('by_code');
            self::assertIsArray($generatedIndex);
            self::assertSame(['item_code', 'spec_owner_id'], $generatedIndex['fields']);
            self::assertSame($index['type'] ?? null, $generatedIndex['type'] ?? null);
            self::assertSame($prefix . 'SpecOwner', $item->getRelation('Owner')->getClass());
            $inverse = $definition['relations']['Owner']['foreignAlias'];
            self::assertSame($prefix . 'SpecItem', $owner->getRelation($inverse)->getClass());
            self::assertSame(Doctrine_Relation::MANY, $owner->getRelation($inverse)->getType());
        });
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testExportedYamlReimportsColumnDimensionsAndRelationKeys(): void
    {
        $this->limitTo(25);
        $this->forAll(DoctrineGenerators::schema())->then(function (array $schema): void {
            // The exporter emits an "alias" option that the YAML importer rejects.
            unset($schema['SpecItem']['columns']['item_code']['name']);
            $schema['SpecItem']['indexes']['by_code']['fields'][0] = 'item_code';
            $prefix = $this->generate($schema);
            $item = $prefix . 'SpecItem';
            $owner = $prefix . 'SpecOwner';
            $export = (new Doctrine_Export_Schema())->buildSchema(null, [$item, $owner]);
            $parsed = (new Doctrine_Import_Schema())->buildSchema($this->yaml($export), 'yml');
            foreach ($schema as $name => $definition) {
                $model = $parsed[$prefix . $name];
                self::assertSame($definition['tableName'], $model['tableName']);
                self::assertEqualsCanonicalizing(array_keys($definition['columns']), array_keys($model['columns']));
                foreach ($definition['columns'] as $column => $expected) {
                    $actual = $model['columns'][$column];
                    self::assertSame($expected['type'], $actual['type']);
                    self::assertSame($expected['length'], (int) $actual['length']);
                    self::assertSame($expected['scale'] ?? 0, (int) ($actual['scale'] ?? 0));
                    self::assertSame($expected['default'] ?? null, $actual['default']);
                    self::assertSame($expected['primary'] ?? false, (bool) $actual['primary']);
                }
            }
            $relation = $parsed[$item]['relations']['Owner'];
            self::assertSame($owner, $relation['class']);
            self::assertSame('spec_owner_id', $relation['local']);
            self::assertSame('id', $relation['foreign']);
        });
    }
}
