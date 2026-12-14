<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('query')]
#[Group('database')]
final class Doctrine_Query_GroupingAndOrderingTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Book', 'ColumnAliasTest');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->conn->exec("INSERT INTO book (id, name) VALUES (1, 'Example')");
        $this->conn->exec("INSERT INTO column_alias_test (column1, column2, book_id)
            VALUES ('alpha', 1, 1), ('beta', 2, 1), ('beta', 2, 1)");
        $this->conn->exec("INSERT INTO email (id, address) VALUES (1, 'first@example.com'), (2, 'second@example.com')");
        $this->conn->exec('INSERT INTO entity (type, email_id) VALUES (0, 1), (0, 2), (0, 2)');
    }

    public static function expressions(): iterable
    {
        yield 'qualified and bare aliases' => array('alias1, m.alias2, anotherField', 'c.column1, c.column2, c.another_column');
        yield 'arithmetic' => array('alias2 + 2.5 * m.bookId', 'c.column2 + 2.5 * c.book_id');
        yield 'integer constant' => array('alias2 + 10', 'c.column2 + 10');
        yield 'named parameter' => array('alias2 + :offset', 'c.column2 + :offset', array('offset' => 3));
        yield 'positional parameter' => array('m.alias2 + ?', 'c.column2 + ?', array(3, 3));
        yield 'quoted and unquoted field names' => array("'m.alias2', m.alias2", "'m.alias2', c.column2");
        yield 'function with a literal' => array("COALESCE(m.alias1, 'unknown')", "COALESCE(c.column1, 'unknown')");
    }

    #[DataProvider('expressions')]
    public function testGroupAndOrderByResolveTheSameExpressions(
        string $expression,
        string $sql,
        array $params = array(),
    ): void {
        // Strict expression checking rejects placeholders mistaken for field names.
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_EXPR);
        $query = $this->query->select('COUNT(m.id) AS total')->from('ColumnAliasTest m')
            ->groupBy($expression)->orderBy($expression);

        self::assertStringEndsWith(" GROUP BY $sql ORDER BY $sql", $query->getSqlQuery());
        self::assertSame(array(1, 2), $this->conn->fetchColumn($query->getSqlQuery(), $params));
    }

    public function testOrderingKeepsDirectionsSeparateFromAggregateAliases(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_EXPR);
        $query = $this->query->select('COUNT(m.id) AS total')->from('ColumnAliasTest m')
            ->groupBy('alias1')->orderBy('total desc, alias1 asc');

        self::assertStringEndsWith(' GROUP BY c.column1 ORDER BY c__0 desc, c.column1 asc', $query->getSqlQuery());
        self::assertSame(array(2, 1), $this->conn->fetchColumn($query->getSqlQuery()));
    }

    public function testGroupingByARelationAddsTheRequiredJoin(): void
    {
        $query = $this->query->select('COUNT(u.id) AS total')->from('User u')->groupBy('u.Email.address');

        $sql = $query->getSqlQuery();
        self::assertStringContainsString('LEFT JOIN email e2 ON e.email_id = e2.id', $sql);
        self::assertStringEndsWith(' GROUP BY e2.address', $sql);
        self::assertEqualsCanonicalizing(array(1, 2), $this->conn->fetchColumn($sql));
    }
}
