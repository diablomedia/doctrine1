<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class NativeDeclarationPropertyTest extends Doctrine_UnitTestCase
{
    use TestTrait;

    private Doctrine_DataDict_Mysql|Doctrine_DataDict_Sqlite $dictionary;

    public function prepareTables(): void
    {
        $this->tables = [];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $dictionary = $this->conn->dataDict;
        if ($this->conn instanceof Doctrine_Connection_Mysql) {
            self::assertInstanceOf(Doctrine_DataDict_Mysql::class, $dictionary);
        } else {
            self::assertInstanceOf(Doctrine_DataDict_Sqlite::class, $dictionary);
        }
        $this->dictionary = $dictionary;
    }

    public function testCharacterTypesRespectLengthAndFixedWidth(): void
    {
        $this->forAll(Generators::choose(1, 255), Generators::bool())->then(function (int $length, bool $fixed): void {
            $expected = $fixed ? "CHAR($length)" : "VARCHAR($length)";
            foreach (['string', 'varchar'] as $type) {
                self::assertSame($expected, $this->dictionary->getNativeDeclaration(['type' => $type, 'length' => $length, 'fixed' => $fixed]));
            }
            self::assertSame("CHAR($length)", $this->dictionary->getNativeDeclaration(['type' => 'char', 'length' => $length]));
        });
    }

    public function testIntegerAliasesUseTheSameStorageWidth(): void
    {
        $this->forAll(Generators::choose(1, 8))->then(function (int $length): void {
            $mysql = [1 => 'TINYINT', 2 => 'SMALLINT', 3 => 'MEDIUMINT', 4 => 'INT'];
            $expected = $this->conn instanceof Doctrine_Connection_Mysql ? ($mysql[$length] ?? 'BIGINT') : 'INTEGER';
            foreach (['int', 'integer'] as $type) {
                self::assertSame($expected, $this->dictionary->getNativeDeclaration(['type' => $type, 'length' => $length]));
            }
        });
    }

    public function testLargeObjectsAdvanceToTheNextStorageClassOnlyAboveEachBoundary(): void
    {
        $regular = $this->conn instanceof Doctrine_Connection_Mysql ? 65532 : 65535;
        $this->forAll(
            Generators::elements([[255, 'TINY', ''], [$regular, '', 'MEDIUM'], [16777215, 'MEDIUM', 'LONG']]),
            Generators::choose(1, 32),
        )->then(function (array $boundary, int $delta): void {
            [$limit, $current, $next] = $boundary;
            foreach ([$limit - $delta => $current, $limit => $current, $limit + $delta => $next] as $length => $prefix) {
                foreach (['clob' => 'TEXT', 'blob' => 'BLOB'] as $type => $family) {
                    self::assertSame($prefix . $family, $this->dictionary->getNativeDeclaration(['type' => $type, 'length' => $length]));
                }
            }
        });
    }

    public function testDecimalScaleOverridesTheConnectionDefault(): void
    {
        $this->forAll(Generators::choose(8, 30), Generators::choose(1, 6), Generators::choose(1, 6))
            ->then(function (int $length, int $scale, int $default): void {
                $this->conn->setAttribute(Doctrine_Core::ATTR_DECIMAL_PLACES, $default);
                $field = ['type' => 'decimal', 'length' => $length];
                foreach ([[$field, $default], [$field + ['scale' => $scale], $scale]] as [$definition, $expected]) {
                    $sql = $this->dictionary->getNativeDeclaration($definition);
                    self::assertSame("DECIMAL($length,$expected)", str_replace(' ', '', $sql));
                }
            });
    }
}
