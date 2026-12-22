<?php

#[\PHPUnit\Framework\Attributes\Group('expression')]
class Doctrine_Expression_SqliteSubstringTestCase extends Doctrine_UnitTestCase
{
    public function testSubstringWithoutLengthUsesSinglePlaceholder(): void
    {
        $sql = 'SELECT ' . $this->conn->expression->substring('?', 3);

        $this->assertSame('SELECT SUBSTR(?, 3)', $sql);
        $this->assertSame('ctrine', $this->conn->fetchOne($sql, array('Doctrine')));
    }

    public function testSubstringSupportsColumnAndExplicitLength(): void
    {
        $expr = $this->conn->expression;

        $this->assertSame('SUBSTR(name, 2)', $expr->substring('name', 2));
        $this->assertSame('SUBSTR(name, 2, 3)', $expr->substring('name', 2, 3));
    }
}
