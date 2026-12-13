<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
class Doctrine_Ticket_1935TestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mysql';

    public function testDuplicatedParamsInSubQuery(): void
    {
        $this->connection->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $q = Doctrine_Query::create()->select('COUNT(a.id) as num_records')
            ->from('Ticket_1935_Article a')
            ->having('num_records > 1')
            ;
        //$results = $q->execute();
        $this->assertEquals('SELECT COUNT(`t`.`id`) AS `t__0` FROM `ticket_1935_article` `t` HAVING `t__0` > 1', $q->getSqlQuery());

        $this->connection->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
    }
}

class Ticket_1935_Article extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('ticket_1935_article');
        $this->hasColumn('title', 'string', 255, array('type' => 'string', 'length' => '255'));
    }
}
