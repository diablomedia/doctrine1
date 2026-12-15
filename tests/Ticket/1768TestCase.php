<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1768TestCase extends Doctrine_UnitTestCase
{
    public function testResultCacheHashShouldProduceDifferentHashesWhenPassingParamsToWhereMethod(): void
    {
        $queryOne = Doctrine_Query::create()
            ->from('Ticket_1768_Foo f')
            ->where('f.bar = ?', 1);

        $queryTwo = Doctrine_Query::create()
            ->from('Ticket_1768_Foo f')
            ->where('f.bar = ?', 2);

        //Result hashes should be different
        $this->assertNotEquals($queryOne->calculateResultCacheHash(), $queryTwo->calculateResultCacheHash());
    }
}
