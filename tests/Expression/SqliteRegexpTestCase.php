<?php

#[\PHPUnit\Framework\Attributes\Group('expression')]
class Doctrine_Expression_SqliteRegexpTestCase extends Doctrine_UnitTestCase
{
    public function testRegexpMatchesAndRejectsValues(): void
    {
        $operator = $this->conn->expression->regexp();

        $this->assertSame('REGEXP', $operator);
        $this->assertSame(1, (int) $this->conn->fetchOne("SELECT 'Ada' $operator '^Ad[a]$'"));
        $this->assertSame(0, (int) $this->conn->fetchOne("SELECT 'Bob' $operator '^Ad[a]$'"));
        $this->assertSame(1, (int) $this->conn->fetchOne("SELECT 'a/b' $operator '^a/b$'"));
        $this->assertSame(1, (int) $this->conn->fetchOne("SELECT 'a/b' $operator '^a\\/b$'"));
    }
}
