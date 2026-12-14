<?php

declare(strict_types=1);

use Eris\Generator;
use Eris\Generators;

final class DoctrineGenerators
{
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
