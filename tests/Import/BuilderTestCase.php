<?php

/*
 *  $Id$
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 * A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 * OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 * LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 * DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 * THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 * (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 *
 * This software consists of voluntary contributions made by many individuals
 * and is licensed under the LGPL. For more information, see
 * <http://www.doctrine-project.org>.
 */

/**
 * Doctrine_Import_BuilderTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('import')]
class Doctrine_Import_BuilderTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';
    protected const MODULE      = 'import';

    private function generatedClass(string $name): ReflectionClass
    {
        if (!class_exists($name)) {
            self::fail("Expected generated class $name to be loadable.");
        }

        return new ReflectionClass($name);
    }

    public function testNestedBehaviorNameIsAttachedToItsParent(): void
    {
        $builder = new Doctrine_Import_Builder();
        $code = $builder->buildActAs(['I18n' => ['actAs' => 'Timestampable']]);

        self::assertStringContainsString('$i18n0->addChild($timestampable1);', $code);
        self::assertStringContainsString('$this->actAs($i18n0);', $code);
        self::assertStringNotContainsString('$this->actAs($timestampable1);', $code);
    }

    public function testOnlyExplicitTrueSuppressesTheTableDefinition(): void
    {
        $builder = new Doctrine_Import_Builder();
        $model = ['className' => 'Invoice', 'columns' => ['amount' => ['type' => 'integer', 'length' => 4]]];
        foreach ([false, 1] as $flag) {
            $code = $builder->buildDefinition($model + ['no_definition' => $flag]);
            self::assertStringContainsString('function setTableDefinition()', $code);
        }
        $code = $builder->buildDefinition($model + ['no_definition' => true]);
        self::assertStringNotContainsString('function setTableDefinition()', $code);
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testGeneratedRecordPreservesSchemaAndFieldAliases(): void
    {
        $builder = new Doctrine_Import_Builder();
        $builder->generateBaseClasses(false);
        $definition = [
            'className' => 'ImportedInvoice',
            'tableName' => 'billing_invoices',
            'columns'   => [
                'id'                   => ['type' => 'integer', 'length' => 8, 'primary' => true],
                'user_id'              => ['type' => 'integer', 'length' => 8, 'notnull' => true],
                'invoice_no as number' => ['type' => 'string', 'length' => 32, 'notnull' => true],
                'balance'              => ['type' => 'decimal', 'length' => 10, 'scale' => 2, 'default' => 0],
            ],
            'indexes'   => ['invoice_number' => ['fields' => ['number'], 'type' => 'unique']],
            'relations' => [
                'Owner' => ['class' => 'User', 'alias' => 'Owner', 'local' => 'user_id', 'foreign' => 'id'],
            ],
            'toString' => 'number',
        ];

        $file = $this->fixtureDirectory() . '/ImportedInvoice.php';
        file_put_contents($file, "<?php\n" . $builder->buildDefinition($definition));
        require $file;

        $table = $this->conn->getTable('ImportedInvoice');
        self::assertSame('billing_invoices', $table->getTableName());
        self::assertSame(['id'], $table->getIdentifierColumnNames());
        self::assertSame('invoice_no', $table->getColumnName('number'));
        self::assertSame(32, $table->getDefinitionOf('number')['length']);
        self::assertSame(2, $table->getDefinitionOf('balance')['scale']);
        self::assertSame(0, $table->getDefinitionOf('balance')['default']);
        self::assertSame(['invoice_no'], $table->getIndex('invoice_number')['fields']);
        self::assertSame('unique', $table->getIndex('invoice_number')['type']);
        self::assertSame('User', $table->getRelation('Owner')->getClass());
        self::assertSame('user_id', $table->getRelation('Owner')->getLocal());
        self::assertSame('id', $table->getRelation('Owner')->getForeign());
        self::assertSame('INV-42', (string) $table->create(['number' => 'INV-42']));

        $docs = $this->generatedClass('ImportedInvoice')->getDocComment();
        self::assertIsString($docs);
        self::assertStringContainsString('@property integer $id', $docs);
        self::assertStringContainsString('@property string $number', $docs);
        self::assertStringContainsString('@property float|null $balance', $docs);
        self::assertStringContainsString('@property User $Owner', $docs);
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testGeneratedCollectionKeepsRelationOptionsAndNamedListeners(): void
    {
        $builder = new Doctrine_Import_Builder();
        $builder->generateBaseClasses(false);
        $definition = [
            'className' => 'ImportedDirectory',
            'tableName' => 'directories',
            'columns'   => [
                'id'       => ['type' => 'integer', 'length' => 8, 'primary' => true],
                'capacity' => ['type' => 'integer', 'length' => 4, 'notnull' => true],
            ],
            'checks'    => ['capacity > 0'],
            'options'   => ['charset' => 'utf8mb4'],
            'relations' => [
                'Numbers' => [
                    'class'    => 'Phonenumber', 'alias' => 'Numbers', 'type' => Doctrine_Relation::MANY,
                    'local'    => 'id', 'foreign' => 'entity_id', 'foreignKeyName' => 'directory_fk',
                    'onDelete' => 'CASCADE', 'onUpdate' => 'RESTRICT', 'cascade' => ['delete'],
                    'orderBy'  => 'phonenumber DESC',
                ],
            ],
            'listeners' => [
                'audit' => ['class' => ImportOptionsListener::class, 'useOptions' => true],
                'plain' => ['class' => ImportOptionsListener::class, 'useOptions' => false],
                Doctrine_Record_Listener::class,
            ],
        ];

        $file = $this->fixtureDirectory() . '/ImportedDirectory.php';
        file_put_contents($file, "<?php\n" . $builder->buildDefinition($definition));
        require $file;

        $table = $this->conn->getTable('ImportedDirectory');
        self::assertSame(['capacity > 0'], $table->getOption('checks'));
        $numbers = $table->getRelation('Numbers');
        self::assertSame(Doctrine_Relation::MANY, $numbers->getType());
        self::assertSame('directory_fk', $numbers->getForeignKeyName());
        self::assertSame('CASCADE', $numbers['onDelete']);
        self::assertSame('RESTRICT', $numbers['onUpdate']);
        self::assertTrue($numbers->isCascadeDelete());
        self::assertSame('p.phonenumber DESC', $numbers->getOrderByStatement('p'));
        $docs = $this->generatedClass('ImportedDirectory')->getDocComment();
        self::assertIsString($docs);
        self::assertStringContainsString('@property Doctrine_Collection $Numbers', $docs);

        $listeners = $table->getRecordListener();
        self::assertSame('utf8mb4', $listeners->get('audit')->getOption('charset'));
        self::assertNull($listeners->get('plain')->getOption('charset'));
        self::assertInstanceOf(Doctrine_Record_Listener::class, $listeners->get(Doctrine_Record_Listener::class));
    }

    public function testBaseClassDocumentsColumnTypesAndAliases(): void
    {
        $builder = new Doctrine_Import_Builder();
        $builder->setOption('classPrefix', 'Domain_');
        $definition = [
            'className'     => 'Item',
            'is_base_class' => true,
            'columns'       => [
                'item_id AS itemId' => ['type' => 'integer', 'primary' => true],
                'tags'              => ['type' => 'set', 'notnull' => false],
                'enabled'           => ['type' => 'BOOLEAN', 'notnull' => true],
                'payload'           => ['type' => 'json', 'notnull' => true],
            ],
            'relations' => ['Owner' => ['class' => 'User', 'alias' => 'Owner']],
        ];
        $stringTypes = ['blob', 'clob', 'timestamp', 'time', 'date', 'datetime', 'enum', 'gzip'];
        foreach ($stringTypes as $type) {
            $definition['columns'][$type . '_value'] = ['type' => $type];
        }

        $docs = $builder->buildPhpDocs($definition);
        self::assertIsString($docs);
        self::assertStringContainsString('@property integer $itemId', $docs);
        self::assertStringContainsString('@property string[]|null $tags', $docs);
        self::assertStringContainsString('@property boolean $enabled', $docs);
        self::assertStringContainsString('@property stdClass|array|null|string|bool|int|float $payload', $docs);
        self::assertStringContainsString('@property Domain_User $Owner', $docs);
        foreach ($stringTypes as $type) {
            self::assertStringContainsString('@property string|null $' . $type . '_value', $docs);
        }

        $definition['is_base_class'] = false;
        self::assertStringNotContainsString('@property', $builder->buildPhpDocs($definition));
    }

    public function testAmbiguousColumnAliasesAreRejected(): void
    {
        $this->expectException(Doctrine_Import_Exception::class);
        $this->expectExceptionMessage('column: item_id as itemId');
        (new Doctrine_Import_Builder())->buildColumns([
            ['name' => 'item_id as itemId', 'alias' => 'otherId', 'type' => 'integer'],
        ]);
    }

    public function testRegeneratingAPackageUpdatesOnlyItsBaseModel(): void
    {
        $path    = $this->fixtureDirectory() . '/models';
        $builder = new Doctrine_Import_Builder();
        $builder->setTargetPath($path);
        $builder->setOption('classPrefix', 'Billing');
        $definition = [
            'className' => 'Receipt',
            'package'   => 'Sales.Orders',
            'tableName' => 'receipts',
            'columns'   => ['id' => ['type' => 'integer', 'length' => 8, 'primary' => true]],
        ];
        $builder->buildRecord($definition);

        $model   = $path . '/Sales/BillingReceipt.php';
        $package = $path . '/packages/Sales/Orders/BillingPackageReceipt.php';
        $base    = $path . '/Sales/generated/BillingBaseReceipt.php';
        self::assertStringContainsString('class BillingReceipt extends BillingPackageReceipt', $this->readFixture($model));
        self::assertStringContainsString('abstract class BillingPackageReceipt extends BillingBaseReceipt', $this->readFixture($package));
        self::assertStringNotContainsString('reference', $this->readFixture($base));

        foreach ([$model, $package] as $file) {
            file_put_contents($file, "\n// Local customization\n", FILE_APPEND);
        }
        $definition['columns']['reference'] = ['type' => 'string', 'length' => 32];
        $builder->buildRecord($definition);

        self::assertStringContainsString("hasColumn('reference', 'string', 32", $this->readFixture($base));
        self::assertStringContainsString('// Local customization', $this->readFixture($model));
        self::assertStringContainsString('// Local customization', $this->readFixture($package));
    }

    public function testInheritanceGeneration(): void
    {
        $path = $this->fixtureDirectory() . '/models';

        $import = new Doctrine_Import_Schema();
        $import->setOption('generateTableClasses', true);
        $import->importSchema('schema.yml', 'yml', $path);

        $models = Doctrine_Core::loadModels($path, Doctrine_Core::MODEL_LOADING_CONSERVATIVE);

        $schemaTestInheritanceParent = $this->generatedClass('SchemaTestInheritanceParent');
        $schemaTestInheritanceChild1 = $this->generatedClass('SchemaTestInheritanceChild1');
        $schemaTestInheritanceChild2 = $this->generatedClass('SchemaTestInheritanceChild2');

        $schemaTestInheritanceParentTable = $this->generatedClass('SchemaTestInheritanceParentTable');
        $schemaTestInheritanceChild1Table = $this->generatedClass('SchemaTestInheritanceChild1Table');
        $schemaTestInheritanceChild2Table = $this->generatedClass('SchemaTestInheritanceChild2Table');

        $this->assertTrue($schemaTestInheritanceParent->isSubClassOf('Doctrine_Record'));
        $this->assertTrue($schemaTestInheritanceParent->isSubClassOf('BaseSchemaTestInheritanceParent'));
        $this->assertTrue($schemaTestInheritanceParent->isSubClassOf('PackageSchemaTestInheritanceParent'));
        $this->assertTrue($schemaTestInheritanceChild1->isSubClassOf('BaseSchemaTestInheritanceChild1'));
        $this->assertTrue($schemaTestInheritanceChild2->isSubClassOf('BaseSchemaTestInheritanceChild2'));

        $this->assertTrue($schemaTestInheritanceChild1->isSubClassOf('SchemaTestInheritanceParent'));
        $this->assertTrue($schemaTestInheritanceChild1->isSubClassOf('BaseSchemaTestInheritanceParent'));

        $this->assertTrue($schemaTestInheritanceChild2->isSubClassOf('SchemaTestInheritanceParent'));
        $this->assertTrue($schemaTestInheritanceChild2->isSubClassOf('BaseSchemaTestInheritanceParent'));
        $this->assertTrue($schemaTestInheritanceChild2->isSubClassOf('SchemaTestInheritanceChild1'));
        $this->assertTrue($schemaTestInheritanceChild2->isSubClassOf('BaseSchemaTestInheritanceChild1'));
        $this->assertTrue($schemaTestInheritanceChild2->isSubClassOf('PackageSchemaTestInheritanceParent'));

        $this->assertTrue($schemaTestInheritanceParentTable->isSubClassOf('Doctrine_Table'));
        $this->assertTrue($schemaTestInheritanceChild1Table->isSubClassOf('SchemaTestInheritanceParentTable'));
        $this->assertTrue($schemaTestInheritanceChild1Table->isSubClassOf('PackageSchemaTestInheritanceParentTable'));

        $this->assertTrue($schemaTestInheritanceChild2Table->isSubClassOf('SchemaTestInheritanceParentTable'));
        $this->assertTrue($schemaTestInheritanceChild2Table->isSubClassOf('PackageSchemaTestInheritanceParentTable'));
        $this->assertTrue($schemaTestInheritanceChild2Table->isSubClassOf('SchemaTestInheritanceChild1Table'));
        $this->assertTrue($schemaTestInheritanceChild2Table->isSubClassOf('PackageSchemaTestInheritanceChild1Table'));

        # Simple Inheritance
        $schemaTestSimpleInheritanceParent = $this->generatedClass('SchemaTestSimpleInheritanceParent');
        $schemaTestSimpleInheritanceChild  = $this->generatedClass('SchemaTestSimpleInheritanceChild');

        $this->assertTrue($schemaTestSimpleInheritanceParent->hasMethod('setTableDefinition'));
        $this->assertTrue($schemaTestSimpleInheritanceChild->isSubClassOf('SchemaTestSimpleInheritanceParent'));

        # Class Table Inheritance
        $schemaTestClassTableInheritanceParent = $this->generatedClass('SchemaTestClassTableInheritanceParent');
        $schemaTestClassTableInheritanceChild  = $this->generatedClass('SchemaTestClassTableInheritanceChild');

        # Concrete Inheritance
        $schemaTestConcreteInheritanceParent = $this->generatedClass('SchemaTestConcreteInheritanceParent');
        $schemaTestConcreteInheritanceChild  = $this->generatedClass('SchemaTestConcreteInheritanceChild');

        # Column Aggregation Inheritance
        $schemaTestColumnAggregationInheritanceParent = $this->generatedClass('SchemaTestColumnAggregationInheritanceParent');
        $schemaTestColumnAggregationInheritanceChild  = $this->generatedClass('SchemaTestColumnAggregationInheritanceChild');

        $sql = Doctrine_Core::generateSqlFromArray(['SchemaTestSimpleInheritanceParent', 'SchemaTestSimpleInheritanceChild']);
        $this->assertCount(1, $sql);
        $this->assertEquals('CREATE TABLE schema_test_simple_inheritance_parent (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(255), description VARCHAR(255))', $sql[0]);

        $sql = Doctrine_Core::generateSqlFromArray(['SchemaTestClassTableInheritanceParent', 'SchemaTestClassTableInheritanceChild']);
        $this->assertCount(2, $sql);
        $this->assertEquals('CREATE TABLE schema_test_class_table_inheritance_parent (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(255))', $sql[0]);
        $this->assertEquals('CREATE TABLE schema_test_class_table_inheritance_child (id INTEGER, title VARCHAR(255), description VARCHAR(255), PRIMARY KEY(id))', $sql[1]);

        $sql = Doctrine_Core::generateSqlFromArray(['SchemaTestConcreteInheritanceParent', 'SchemaTestConcreteInheritanceChild']);
        $this->assertCount(2, $sql);
        $this->assertEquals('CREATE TABLE schema_test_concrete_inheritance_parent (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(255))', $sql[0]);
        $this->assertEquals('CREATE TABLE schema_test_concrete_inheritance_child (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(255), title VARCHAR(255), description VARCHAR(255))', $sql[1]);

        $sql = Doctrine_Core::generateSqlFromArray(['SchemaTestColumnAggregationInheritanceParent', 'SchemaTestColumnAggregationInheritanceChild']);
        $this->assertCount(2, $sql);
        $this->assertEquals('CREATE TABLE schema_test_column_aggregation_inheritance_parent (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(255), type VARCHAR(255), title VARCHAR(255), description VARCHAR(255))', $sql[0]);
        $this->assertEquals('CREATE INDEX schema_test_column_aggregation_inheritance_parent_type_idx ON schema_test_column_aggregation_inheritance_parent (type)', $sql[1]);
    }

    public function testBaseTableClass(): void
    {
        $builder = new Doctrine_Import_Builder();
        $builder->setOption('baseTableClassName', 'MyBaseTable');
        $class = $builder->buildTableClassDefinition('MyTestTable', ['className' => 'MyTest']);
        $this->assertStringContainsString('class MyTestTable extends MyBaseTable', $class);
    }

    public function testReservedAccessorNamesAreRejectedWhenOverridesAreEnabled(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_AUTO_ACCESSOR_OVERRIDE, true);
        $this->expectException(Doctrine_Import_Exception::class);
        $this->expectExceptionMessage('field name "table"');
        (new Doctrine_Import_Builder())->buildColumns(['record_table' => ['alias' => 'table', 'type' => 'string', 'length' => 16]]);
    }
}

final class ImportOptionsListener extends Doctrine_Record_Listener
{
    public function __construct(array $options)
    {
        $this->setOption($options);
    }
}
