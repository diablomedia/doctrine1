<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

final class QueryTokenizerTest extends TestCase
{
    use TestTrait;

    public function testSqlExplodePreservesQuotedAndParenthesizedTerms(): void
    {
        $tokenizer = new Doctrine_Query_Tokenizer();

        $this->forAll(
            Generators::elements(' ', ', ', ' AND ', ' OR '),
            Generators::elements("'", '"'),
            Generators::choose(1, 5)
        )->then(static function (string $delimiter, string $quote, int $depth) use ($tokenizer): void {
            $literal = "{$quote}left{$delimiter}(right{$quote}";
            $group   = str_repeat('(', $depth)
                . implode($delimiter, array('before', $literal, 'after'))
                . str_repeat(')', $depth);
            $terms = array('first', $literal, $group, 'last');

            self::assertSame($terms, $tokenizer->sqlExplode(implode($delimiter, $terms), $delimiter));
        });
    }
}
