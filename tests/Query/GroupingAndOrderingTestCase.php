<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('query')]
final class Doctrine_Query_GroupingAndOrderingTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';

    public static function expressions(): iterable
    {
        yield 'qualified and bare aliases' => ['alias1, m.alias2, anotherField', 'c.column1, c.column2, c.another_column'];
        yield 'arithmetic' => ['alias2 + 2.5 * m.bookId', 'c.column2 + 2.5 * c.book_id'];
        yield 'integer constant' => ['alias2 + 10', 'c.column2 + 10'];
        yield 'named parameter' => ['alias2 + :offset', 'c.column2 + :offset'];
        yield 'positional parameter' => ['m.alias2 + ?', 'c.column2 + ?'];
        yield 'quoted and unquoted field names' => ["'m.alias2', m.alias2", "'m.alias2', c.column2"];
        yield 'function with a literal' => ["COALESCE(m.alias1, 'unknown')", "COALESCE(c.column1, 'unknown')"];
    }

    #[DataProvider('expressions')]
    public function testGroupAndOrderByResolveTheSameExpressions(string $expression, string $sql): void
    {
        // Strict expression checking rejects placeholders mistaken for field names.
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_EXPR);
        $query = $this->query->select('m.id')->from('ColumnAliasTest m')
            ->groupBy($expression)->orderBy($expression);

        self::assertStringEndsWith(" GROUP BY $sql ORDER BY $sql", $query->getSqlQuery());
    }

    public function testOrderingKeepsDirectionsSeparateFromAggregateAliases(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_EXPR);
        $query = $this->query->select('m.alias1, COUNT(m.id) AS total')->from('ColumnAliasTest m')
            ->groupBy('alias1')->orderBy('total desc, alias1 asc');

        self::assertStringEndsWith(' GROUP BY c.column1 ORDER BY c__0 desc, c.column1 asc', $query->getSqlQuery());
    }

    public function testGroupingByARelationAddsTheRequiredJoin(): void
    {
        $query = $this->query->select('u.id')->from('User u')->groupBy('u.Email.address');

        $sql = $query->getSqlQuery();
        self::assertStringContainsString('LEFT JOIN email e2 ON e.email_id = e2.id', $sql);
        self::assertStringEndsWith(' GROUP BY e2.address', $sql);
    }
}
