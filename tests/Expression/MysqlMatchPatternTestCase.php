<?php

#[\PHPUnit\Framework\Attributes\Group('expression')]
class Doctrine_Expression_MysqlMatchPatternTestCase extends \PHPUnit\Framework\TestCase
{
    private Doctrine_Expression_Mysql $expr;

    protected function setUp(): void
    {
        $connection = Doctrine_Manager::getInstance()->openConnection(
            new Doctrine_Adapter_Mock('Mysql'),
            'mysql-match-pattern'
        );
        $this->expr = new Doctrine_Expression_Mysql($connection);
    }

    public function testLikeBuildsEscapedPattern(): void
    {
        $this->assertSame(
            "name LIKE BINARY 'O''Reilly%'",
            $this->expr->matchPattern(array("O'Reilly", '%'), 'LIKE', 'name')
        );
        $this->assertSame(
            "name LIKE BINARY '50\\\\%\\\\_x%'",
            $this->expr->matchPattern(array('50%_x', '%'), 'LIKE', 'name')
        );
        $this->assertSame(
            "name LIKE BINARY '\\\\\\\\'' OR 1=1 -- %'",
            $this->expr->matchPattern(array("\\' OR 1=1 -- ", '%'), 'LIKE', 'name')
        );
    }

    public function testIlikeSupportsWildcardOnlyPattern(): void
    {
        $this->assertSame(
            "name LIKE '%'",
            $this->expr->matchPattern(array(1 => '%'), 'ILIKE', 'name')
        );
    }
}
