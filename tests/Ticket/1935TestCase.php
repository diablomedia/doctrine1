<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1935TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Ticket_1935_Article'];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->conn->exec("INSERT INTO ticket_1935_article (title) VALUES ('one'), ('two')");
    }

    public function testQuotedAggregateAliasInHaving(): void
    {
        $this->connection->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $q = Doctrine_Query::create()->select('COUNT(a.id) as num_records')
            ->from('Ticket_1935_Article a')
            ->having('num_records > 1');

        $expected = 'SELECT COUNT(`t`.`id`) AS `t__0` FROM `ticket_1935_article` `t` HAVING `t__0` > 1';
        $this->assertSame(str_replace('`', $this->conn->identifier_quoting['start'], $expected), $q->getSqlQuery());
        $this->assertSame(2, (int) $q->fetchOne([], Doctrine_Core::HYDRATE_SINGLE_SCALAR));

        $q->having('num_records > ?', 1);
        if ($this->conn instanceof Doctrine_Connection_Sqlite) {
            self::assertSame([], $q->fetchArray());
        } else {
            $this->assertSame(2, (int) $q->fetchOne([], Doctrine_Core::HYDRATE_SINGLE_SCALAR));
        }
        $q->having('num_records > ?', 2);
        $this->assertSame([], $q->fetchArray());
    }
}

class Ticket_1935_Article extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('ticket_1935_article');
        $this->hasColumn('title', 'string', 255, ['type' => 'string', 'length' => '255']);
    }
}
