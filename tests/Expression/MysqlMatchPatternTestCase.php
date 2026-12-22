<?php

#[\PHPUnit\Framework\Attributes\Group('expression')]
class Doctrine_Expression_MysqlMatchPatternTestCase extends \PHPUnit\Framework\TestCase
{
    private Doctrine_Manager $manager;
    private Doctrine_Connection_Mysql $connection;
    private Doctrine_Expression_Mysql $expr;
    private ?string $previousConnectionKey = null;

    protected function setUp(): void
    {
        $this->manager = Doctrine_Manager::getInstance();
        $connections = $this->manager->getConnections();
        if ($connections !== []) {
            $previous = array_search($this->manager->getCurrentConnection(), $connections, true);
            $this->previousConnectionKey = $previous === false ? null : (string) $previous;
        }
        $this->connection = $this->manager->openConnection(
            new Doctrine_Adapter_Mock('Mysql'),
            'mysql-match-pattern'
        );
        $this->expr = new Doctrine_Expression_Mysql($this->connection);
    }

    protected function tearDown(): void
    {
        $this->manager->closeConnection($this->connection);
        if ($this->previousConnectionKey !== null && isset($this->manager->getConnections()[$this->previousConnectionKey])) {
            $this->manager->setCurrentConnection($this->previousConnectionKey);
        }
    }

    public function testLikeBuildsEscapedPattern(): void
    {
        $quote = fn (string $value): string => $this->connection->getDbh()->quote($value);

        $this->assertSame(
            'name LIKE BINARY CONCAT(' . $quote("O'Reilly") . ", " . $quote('%') . ')',
            $this->expr->matchPattern(array("O'Reilly", '%'), 'LIKE', 'name')
        );
        $this->assertSame(
            'name LIKE BINARY CONCAT(' . $quote('50\\%\\_x') . ", " . $quote('%') . ')',
            $this->expr->matchPattern(array('50%_x', '%'), 'LIKE', 'name')
        );
    }

    public function testEmptyPatternBecomesQuotedEmptyString(): void
    {
        $this->assertSame(
            "name LIKE BINARY ''",
            $this->expr->matchPattern(array(), 'LIKE', 'name')
        );
    }

    public function testIlikeSupportsWildcardOnlyPattern(): void
    {
        $this->assertSame(
            "name LIKE '%'",
            $this->expr->matchPattern(array(1 => '%'), 'ILIKE', 'name')
        );
    }

    public function testLiteralBackslashAndQuoteRemainInsideQuotedPattern(): void
    {
        $evil = "\\' OR 1=1 -- ";
        $escaped = $this->connection->formatter->escapePattern($evil);
        $quote = $this->connection->getDbh()->quote($escaped);

        $this->assertSame(
            'name LIKE BINARY CONCAT(' . $quote . ", '" . '%' . "')",
            $this->expr->matchPattern(array($evil, '%'), 'LIKE', 'name')
        );
    }
}
