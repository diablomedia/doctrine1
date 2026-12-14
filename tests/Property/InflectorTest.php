<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

final class InflectorTest extends TestCase
{
    use TestTrait;

    public function testUrlizePreservesWordsAndProducesAStableSlug(): void
    {
        $this->forAll(
            Generators::seq(Generators::elements('PHP', 'v2', '0', 'Café', 'release', 'API')),
            Generators::elements(' ', '--', ' / ', '_', '::', "\t", '?!')
        )->then(static function (array $words, string $separator): void {
            $text = $separator . implode($separator, $words) . $separator;
            $slug = Doctrine_Inflector::urlize($text);

            $expected = strtolower(str_replace('é', 'e', implode('-', $words)));
            self::assertSame($expected, $slug);
            self::assertSame($slug, Doctrine_Inflector::urlize($slug));
        });
    }

    public function testSnakeCaseTableNamesRoundTripThroughClassNames(): void
    {
        $this->forAll(
            Generators::seq(Generators::elements('account', 'api', 'token', 'log', 'entry', 'v2'))
        )->then(static function (array $suffixes): void {
            $words     = array('model', ...$suffixes);
            $tableName = implode('_', $words);
            $className = Doctrine_Inflector::classify($tableName);

            self::assertSame(implode('', array_map('ucfirst', $words)), $className);
            self::assertSame($tableName, Doctrine_Inflector::tableize($className));
        });
    }
}
