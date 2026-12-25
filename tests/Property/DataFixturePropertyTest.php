<?php

declare(strict_types=1);

use Eris\Generators;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

// Doctrine_Data initializes all loaded models, including those from other tests.
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
#[\PHPUnit\Framework\Attributes\Group('database')]
final class DataFixturePropertyTest extends WritePropertyTestBase
{
    public function prepareTables(): void
    {
        $this->tables = [Forum_Category::class, Forum_Board::class];
        parent::prepareTables();
    }

    public function prepareData(): void {}

    public function testYamlPreservesNullsAndStringsThatLookLikeScalars(): void
    {
        $this->limitTo(25);
        $values = [null, '', '0', '00', '-1', '1.0', 'false', 'yes', 'null', '2026-01-01', "O'Neil", 'café', 'a: b', 'x # y', "a\nb"];
        $this->forAll(Generators::vector(4, Generators::elements($values)))
            ->then($this->isolated(function (array $descriptions): void {
                $table = $this->conn->getTable(Forum_Category::class)->getTableName();
                foreach ($descriptions as $i => $description) {
                    $this->conn->execute("INSERT INTO $table (name, description) VALUES (?, ?)", ["cat$i", $description]);
                }
                $data = new Doctrine_Data();
                $path = $this->fixtureDirectory() . '/categories.yml';
                $data->exportData($path, 'yml', [Forum_Category::class]);
                $this->conn->execute("DELETE FROM $table");
                $this->conn->clear();
                $data->importData($path, 'yml', [Forum_Category::class], true);
                self::assertSame($descriptions, $this->conn->fetchColumn("SELECT description FROM $table ORDER BY name"));
            }));
    }

    public function testImportRebindsSharedReferencesAfterIdsChange(): void
    {
        $this->limitTo(20);
        $this->forAll(Generators::vector(4, Generators::elements(1, 2, null)), Generators::bool())
            ->then($this->isolated(function (array $owners, bool $split): void {
                $categories = $this->conn->getTable(Forum_Category::class)->getTableName();
                $boards = $this->conn->getTable(Forum_Board::class)->getTableName();
                $this->conn->execute("INSERT INTO $categories (id, name) VALUES (1, 'first'), (2, 'second')");
                foreach ($owners as $i => $owner) {
                    $this->conn->execute("INSERT INTO $boards (name, category_id) VALUES (?, ?)", ["board$i", $owner]);
                }

                $data = new Doctrine_Data();
                $models = [Forum_Board::class, Forum_Category::class];
                $dir = $this->fixtureDirectory();
                $path = $split ? $dir . '/split' : $dir . '/combined.yml';
                if ($split && !is_dir($path)) {
                    mkdir($path);
                }
                $data->exportData($path, 'yml', $models, $split);
                $this->conn->execute("DELETE FROM $boards");
                $this->conn->execute("DELETE FROM $categories");
                $this->conn->clear();
                // Force new IDs even on SQLite, which can reuse deleted IDs.
                $this->conn->execute("INSERT INTO $categories (id, name) VALUES (10, 'existing')");
                $data->importData($path, 'yml', $models, true);
                self::assertSame(['existing', 'first', 'second'], $this->conn->fetchColumn("SELECT name FROM $categories ORDER BY name"));
                $rows = $this->conn->fetchColumn("SELECT c.name FROM $boards b LEFT JOIN $categories c ON c.id = b.category_id ORDER BY b.name");
                $expected = array_map(static fn(?int $id): ?string => $id === null ? null : [1 => 'first', 2 => 'second'][$id], $owners);
                self::assertSame($expected, $rows);
            }));
    }
}
