<?php

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[Group('cli')]
#[Group('migration')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class Doctrine_Task_GenerateMigrationsDbTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->conn->exec('CREATE TABLE task_widget (id INTEGER PRIMARY KEY)');
    }

    public function prepareData(): void
    {
        file_put_contents(
            $this->fixtureDirectory() . '/1_initial.php',
            '<?php class InitialWidgetMigration extends Doctrine_Migration_Base {}',
        );
    }

    public function testExistingMigrationsAllowGenerationFromASchemaDifference(): void
    {
        $path = $this->fixtureDirectory();
        $schema = $this->writeYamlFixture("TaskWidget:\n  columns:\n    title: string(30)\n");
        $task = new Doctrine_Task_GenerateMigrationsDb();
        $task->setArguments(['migrations_path' => $path, 'yaml_schema_path' => $schema]);
        $task->execute();

        $files = glob($path . '/*_version2.php');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        self::assertStringContainsString("addColumn('task_widget', 'title'", $this->readFixture($files[0]));
    }

    public function testExistingMigrationsWithoutChangesReportFailure(): void
    {
        $task = new Doctrine_Task_GenerateMigrationsDb();
        $task->setArguments(['migrations_path' => $this->fixtureDirectory()]);

        $this->expectException(Doctrine_Task_Exception::class);
        $this->expectExceptionMessage('Could not generate migration classes from database');
        $task->execute();
    }
}
