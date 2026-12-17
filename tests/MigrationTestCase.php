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
 * Doctrine_MigrationTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('migration')]
class Doctrine_MigrationTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['MigrationPhonenumber', 'MigrationUser', 'MigrationProfile'];
        parent::prepareTables();
    }

    public function prepareData(): void {}

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testVersionPersistsAcrossMigrationInstances(): void
    {
        $first = new Doctrine_Migration('migration_classes');
        $first->setCurrentVersion(3);
        $second = new Doctrine_Migration('migration_classes');
        $this->assertEquals(3, $second->getCurrentVersion());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testDryRunLeavesTheStoredVersionUnchanged(): void
    {
        $migration = new Doctrine_Migration('migration_classes');
        // Versions 5 through 11 contain no schema changes.
        $migration->setCurrentVersion(4);
        $this->assertSame(11, $migration->migrateDryRun());
        $this->assertSame(4, $migration->getCurrentVersion());
        $this->assertSame(0, $this->conn->getTransactionLevel());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testVersionsAdvanceAndRevertWithoutDuplicatingTheVersionRow(): void
    {
        $migration = new Doctrine_Migration('migration_classes');
        $migration->setCurrentVersion(4);
        $this->assertSame(11, $migration->migrate());
        $this->assertSame(11, $migration->getCurrentVersion());
        $this->assertSame(5, $migration->migrate(5));
        $this->assertSame([5], $this->conn->fetchColumn('SELECT version FROM ' . $migration->getTableName()));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testVersionLookupFailureIsHandledInsideTheMigrationTransaction(): void
    {
        $migration = new class (null, $this->conn) extends Doctrine_Migration {
            public function getLatestVersion(): int
            {
                throw new RuntimeException('Cannot resolve version');
            }
        };

        self::assertFalse($migration->migrateDryRun());
        self::assertSame(1, $migration->getNumErrors());
        self::assertSame('Cannot resolve version', $migration->getErrors()[0]->getMessage());
        self::assertSame(0, $this->conn->getTransactionLevel());

        $this->expectException(Doctrine_Migration_Exception::class);
        $this->expectExceptionMessage('Cannot resolve version');
        $migration->migrate();
    }

    public function testMigration(): void
    {
        $migration = new Doctrine_Migration('migration_classes');
        $this->assertFalse($migration->hasMigrated());
        $migration->setCurrentVersion(3);
        $migration->migrate(0);
        $this->assertEquals(0, $migration->getCurrentVersion());
        $this->assertEquals(11, $migration->getLatestVersion());
        $this->assertEquals(12, $migration->getNextVersion());
        $current = $migration->getCurrentVersion();
        $migration->setCurrentVersion(100);
        $this->assertEquals(100, $migration->getCurrentVersion());
        $migration->setCurrentVersion($current);

        $migration->migrate(3);
        $this->assertTrue($migration->hasMigrated());
        $this->assertEquals(3, $migration->getCurrentVersion());
        $this->assertTrue($this->conn->import->tableExists('migration_phonenumber'));
        $this->assertTrue($this->conn->import->tableExists('migration_user'));
        $this->assertTrue($this->conn->import->tableExists('migration_profile'));
        $migration->migrate(4);
        $this->assertFalse($this->conn->import->tableExists('migration_profile'));

        $migration->migrate(0);
        $this->assertEquals(0, $migration->getCurrentVersion());
        $this->assertInstanceOf(AddPhonenumber::class, $migration->getMigrationClass(1));
        $this->assertInstanceOf(AddUser::class, $migration->getMigrationClass(2));
        $this->assertInstanceOf(AddProfile::class, $migration->getMigrationClass(3));
        $this->assertInstanceOf(DropProfile::class, $migration->getMigrationClass(4));
        $this->assertFalse($this->conn->import->tableExists('migration_phonenumber'));
        $this->assertFalse($this->conn->import->tableExists('migration_user'));
        $this->assertFalse($this->conn->import->tableExists('migration_profile'));
        $this->assertEquals([
            1  => 'AddPhonenumber',
            2  => 'AddUser',
            3  => 'AddProfile',
            4  => 'DropProfile',
            5  => 'Test5',
            6  => 'Test6',
            7  => 'Test7',
            8  => 'Test8',
            9  => 'Test9',
            10 => 'Test10',
            11 => 'Test11',
        ], $migration->getMigrationClasses());
    }

    public function testMigrationDefaultsToLatestVersion(): void
    {
        $this->conn->exec('DROP TABLE migration_phonenumber');
        $this->conn->exec('DROP TABLE migration_user');
        $this->conn->exec('DROP TABLE migration_profile');
        $migration = new Doctrine_Migration('migration_classes');
        $migration->setCurrentVersion(0);
        $latest = $migration->getLatestVersion();

        $this->assertEquals($latest, $migration->migrateDryRun());
        $this->assertEquals(0, $migration->getCurrentVersion());
        $this->assertFalse($this->conn->import->tableExists('migration_phonenumber'));

        $this->assertEquals($latest, $migration->migrate());
        $this->assertEquals($latest, $migration->getCurrentVersion());
        $this->assertTrue($this->conn->import->tableExists('migration_phonenumber'));

        $migration->migrate(0);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testMigrateClearsErrors(): void
    {
        $migration = new Doctrine_Migration('migration_classes');
        $migration->setCurrentVersion(3);
        $this->assertFalse($migration->migrateDryRun(3));
        $this->assertTrue($migration->hasErrors());
        $this->assertSame(1, $migration->getNumErrors());

        try {
            $migration->migrate(3);
            $this->fail('Migrating to the current version should fail.');
        } catch (Doctrine_Migration_Exception $e) {
            $this->assertTrue($migration->hasErrors());
            $this->assertSame(1, $migration->getNumErrors());
            $this->assertSame(3, $migration->getCurrentVersion());
            $this->assertSame(0, $this->conn->getTransactionLevel());
        }

        $migration->clearErrors();
        $this->assertFalse($migration->hasErrors());
        $this->assertEquals(0, $migration->getNumErrors());
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testGeneratedMigrationReplaysSchemaChangesInBothDirections(): void
    {
        $builder = new Doctrine_Migration_Builder();
        $column  = ['type' => 'string', 'length' => 32, 'notnull' => true, 'default' => 'pending'];
        $index   = ['fields' => ['status']];
        $up      = [
            $builder->buildAddColumn('invoices', 'status', $column),
            $builder->buildAddIndex('invoices', 'by_status', $index),
        ];
        $down = [
            $builder->buildRemoveIndex('invoices', 'by_status', $index),
            $builder->buildRemoveColumn('invoices', 'status', $column),
        ];

        $file = $this->fixtureDirectory() . '/AddInvoiceStatus.php';
        file_put_contents($file, $builder->generateMigrationClass(
            'add_invoice_status',
            [],
            implode(PHP_EOL, $up),
            implode(PHP_EOL, $down),
            true,
        ));
        require $file;

        self::assertTrue(class_exists('AddInvoiceStatus', false));
        $migration = new AddInvoiceStatus();
        $migration->up();
        $migration->down();

        $expected = new class extends Doctrine_Migration_Base {};
        $expected->addColumn('invoices', 'status', 'string', '32', ['notnull' => true, 'default' => 'pending']);
        $expected->addIndex('invoices', 'by_status', $index);
        $expected->removeIndex('invoices', 'by_status');
        $expected->removeColumn('invoices', 'status');
        self::assertSame($expected->getChanges(), $migration->getChanges());
    }

    public function testMigrationBuildersReuseTemplateWithDifferentClassNames(): void
    {
        $first = new Doctrine_Migration_Builder();
        $this->assertStringContainsString('class CreateUsers', $first->generateMigrationClass('create_users'));

        $second = new Doctrine_Migration_Builder();
        $this->assertStringContainsString('class CreateGroups', $second->generateMigrationClass('create_groups'));
    }

    public function testMigrationClassNameInflected(): void
    {
        $tests = ['test-class-Name',
            'test_class_name',
            'test:class:name',
            'test(class)name',
            'test*class*name',
            'test class name',
            'test&class&name'];

        $builder = new Doctrine_Migration_Builder();

        foreach ($tests as $test) {
            $code = $builder->generateMigrationClass($test);
            $this->assertStringContainsString('class TestClassName', $code);
        }
    }
}

class MigrationPhonenumber extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('user_id', 'integer');
        $this->hasColumn('phonenumber', 'string', 255);
    }
}

class MigrationUser extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('username', 'string', 255);
        $this->hasColumn('password', 'string', 255);
    }
}

class MigrationProfile extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
    }
}
