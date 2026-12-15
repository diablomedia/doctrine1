<?php

declare(strict_types=1);

use Eris\Generator;
use Eris\Generators;

final class DoctrineGenerators
{
    // Keep the text after a statement separator inert, even if binding regresses.
    public const SQL_DELIMITER_CASES = [
        "'", '"', "''", '""', "\\'", '\\"', '\\', "O'Neil\\",
        "'); [marker]", '"); [marker]', "a;b", "a\0b", "a\r\nb",
        'note -- draft', 'note #1', 'note /* draft */', ':id; ?',
    ];

    /**
     * Keep each operation atomic. Shrinking a sequence of nested tuples in Eris
     * would build a Cartesian product of the shrink candidates for every step.
     * @param list<string> $actions
     * @param list<int> $firstKeys
     * @param list<int> $secondKeys
     * @return Generator<list<array{string, int, int}>>
     */
    public static function operations(array $actions, array $firstKeys, array $secondKeys): Generator
    {
        $steps = [];
        foreach ($actions as $action) {
            foreach ($firstKeys as $first) {
                foreach ($secondKeys as $second) {
                    $steps[] = [$action, $first, $second];
                }
            }
        }
        return Generators::seq(Generators::elements($steps));
    }

    /**
     * A small domain makes repeated assignments and reversals common.
     * @return Generator<list<string|array>>
     */
    public static function recordOperations(): Generator
    {
        return Generators::seq(Generators::elements([
            ['integertest' => 0],
            ['integertest' => 1],
            ['booltest' => false],
            ['booltest' => true],
            ['stringtest' => null],
            ['stringtest' => ''],
            ['stringtest' => '0'],
            ['stringtest' => '00'],
            'save',
            'refresh',
            'reload',
            'serialize',
        ]));
    }

    /**
     * Grow a predicate one branch at a time. Eris can shrink it by dropping steps.
     * @return Generator<array>
     */
    public static function conditionTree(): Generator
    {
        $leaves = [['IS NULL'], ['IS NOT NULL']];
        foreach ([[0, 1], [1, 4], [4, 4], [6, 1], [3, 9]] as [$a, $b]) {
            foreach (['BETWEEN', 'NOT BETWEEN', 'IN'] as $operator) {
                $leaves[] = [$operator, $a, $b];
            }
        }
        $steps = [['NOT']];
        foreach ($leaves as $leaf) {
            $steps[] = ['AND', $leaf];
            $steps[] = ['OR', $leaf];
        }
        return Generators::map(
            static fn(array $parts): array => self::combineConditions($parts[0], $parts[1]),
            Generators::tuple(Generators::elements($leaves), Generators::seq(Generators::elements($steps))),
        );
    }

    private static function combineConditions(array $tree, array $steps): array
    {
        foreach ($steps as $step) {
            $tree = $step[0] === 'NOT' ? ['NOT', $tree] : [$step[0], $tree, $step[1]];
        }
        return $tree;
    }

    /** @return Generator<array> */
    public static function schema(): Generator
    {
        return Generators::map(
            static function (array $parts): array {
                [$width, $length, $scale, $alias, $inverse, $default, $unique] = $parts;
                $id = ['type' => 'integer', 'length' => $width, 'primary' => true];
                $index = ['fields' => [$alias, 'spec_owner_id']];
                if ($unique) {
                    $index['type'] = 'unique';
                }
                return [
                    'SpecOwner' => [
                        'tableName' => 'spec_owner',
                        'columns' => ['id' => $id, 'label' => ['type' => 'string', 'length' => $length]],
                    ],
                    'SpecItem' => [
                        'tableName' => 'spec_item',
                        'columns' => [
                            'id' => $id,
                            'spec_owner_id' => ['type' => 'integer', 'length' => $width],
                            'item_code' => ['name' => "item_code as $alias", 'type' => 'string', 'length' => $length, 'default' => $default],
                            'amount' => ['type' => 'decimal', 'length' => 10, 'scale' => $scale],
                        ],
                        'relations' => ['Owner' => [
                            'class' => 'SpecOwner', 'local' => 'spec_owner_id', 'foreign' => 'id', 'foreignAlias' => $inverse,
                        ]],
                        'indexes' => ['by_code' => $index],
                    ],
                ];
            },
            Generators::tuple(
                Generators::elements(2, 4, 8),
                Generators::elements(12, 16, 31, 64, 255),
                Generators::choose(1, 4),
                Generators::elements('code', 'reference', 'sku'),
                Generators::elements('Items', 'Products', 'Entries'),
                Generators::elements('', '0', '00', "O'Neil", 'café'),
                Generators::bool(),
            ),
        );
    }

    /** @return Generator<string> */
    public static function sqlDelimiterText(): Generator
    {
        // Exercise odd and even runs of backslashes immediately before a delimiter.
        return Generators::map(
            static fn(array $parts): string => implode('', $parts),
            Generators::tuple(
                Generators::elements('', 'Ada', 'é', '本'),
                Generators::map(static fn(int $count): string => str_repeat('\\', $count), Generators::choose(0, 3)),
                Generators::elements(self::SQL_DELIMITER_CASES),
                Generators::elements('', "'", '"', '\\', "\n", ' end'),
            ),
        );
    }

    /** @return Generator<string> */
    public static function boundText(): Generator
    {
        $text = Generators::map(
            static fn(array $fragments): string => implode('', $fragments),
            Generators::seq(Generators::elements([
                'Ada', '0', '00', 'é', '本', ' ', "\t", "\n", "'", '"',
                '\\', '?', ':id', '%', '_', '(', ')', ',', '.', '=',
            ])),
        );

        return Generators::oneOf($text, self::sqlDelimiterText());
    }

    /** @return Generator<string> */
    public static function paddedInteger(): Generator
    {
        return Generators::map(
            static fn(array $parts): string => str_repeat('0', $parts[0]) . $parts[1],
            Generators::tuple(Generators::choose(1, 6), Generators::nat()),
        );
    }

    /**
     * Keep the last digit nonzero and the scale small enough to avoid scientific notation.
     * @return Generator<string>
     */
    public static function decimal(): Generator
    {
        return Generators::map(
            static fn(array $parts): string => $parts[0] . '.' . str_repeat('0', $parts[1]) . $parts[2],
            Generators::tuple(Generators::nat(), Generators::choose(0, 2), Generators::choose(1, 9)),
        );
    }

    /** @return Generator<null|bool|int|float|string|array> */
    public static function falsy(): Generator
    {
        return Generators::elements([null, false, 0, 0.0, '', '0', []]);
    }

    /** @return Generator<string> */
    public static function fieldStem(): Generator
    {
        return Generators::map(
            static fn(array $parts): string => $parts[0] . $parts[1],
            Generators::tuple(
                Generators::elements('item', 'book', 'account', 'entry', 'user'),
                Generators::elements('', 'Code', 'Key', 'Number', 'Value'),
            ),
        );
    }
}
