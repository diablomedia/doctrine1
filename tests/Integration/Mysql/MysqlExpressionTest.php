<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('database')]
#[Group('expression')]
final class MysqlExpressionTest extends TestCase
{
    private Doctrine_Connection_Mysql $conn;
    private Doctrine_Expression_Mysql $expr;

    protected function setUp(): void
    {
        $conn = Doctrine_Manager::connection(Doctrine_TestDatabase::connect('mysql'));
        self::assertInstanceOf(Doctrine_Connection_Mysql::class, $conn);
        $this->conn = $conn;
        $expr       = $this->conn->expression;
        self::assertInstanceOf(Doctrine_Expression_Mysql::class, $expr);
        $this->expr = $expr;
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::resetInstance();
    }

    public function testDatePartsPreserveLeapDayAndNull(): void
    {
        $parts = array(
            $this->expr->year('event_date'),
            $this->expr->month('event_date'),
            $this->expr->day('event_date'),
        );
        $sql = 'SELECT ' . implode(', ', $parts) . ' FROM (SELECT CAST(? AS DATETIME) AS event_date) AS events';
        self::assertSame(array(2024, 2, 29), $this->conn->fetchArray($sql, array('2024-02-29 23:59:59')));
        self::assertSame(array(null, null, null), $this->conn->fetchArray($sql, array(null)));
    }

    public function testGuidGeneratesDistinctIdentifiers(): void
    {
        $sql   = 'SELECT ' . $this->expr->guid();
        $first = $this->conn->fetchOne($sql);
        self::assertMatchesRegularExpression('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i', $first);
        self::assertNotSame($first, $this->conn->fetchOne($sql));
    }

    public function testRegularExpressionMatchesBoundPattern(): void
    {
        $sql     = 'SELECT ? ' . $this->expr->regexp() . ' ?';
        $pattern = '^INV-[0-9]{4}$';
        self::assertSame(1, $this->conn->fetchOne($sql, array('INV-1234', $pattern)));
        self::assertSame(0, $this->conn->fetchOne($sql, array('INV-12AB', $pattern)));
    }

    public function testSoundexMatchesSimilarNames(): void
    {
        $sql  = 'SELECT ' . $this->expr->soundex('?');
        $code = $this->conn->fetchOne($sql, array('Robert'));
        self::assertSame('R163', $code);
        self::assertSame($code, $this->conn->fetchOne($sql, array('Rupert')));
        self::assertNotSame($code, $this->conn->fetchOne($sql, array('Alice')));
    }

    public function testLocateReturnsTheFirstPositionOrZeroWhenAbsent(): void
    {
        $sql = 'SELECT ' . $this->expr->locate('?', '?');
        self::assertSame(2, $this->conn->fetchOne($sql, array('an', 'banana')));
        self::assertSame(0, $this->conn->fetchOne($sql, array('xy', 'banana')));
    }

    public function testMatchPatternRejectsUnknownOperators(): void
    {
        $this->expectException(Doctrine_Expression_Exception::class);
        $this->expectExceptionMessage('UNSUPPORTED');
        $this->expr->matchPattern(array('Ada'), 'unsupported', 'name');
    }
}
