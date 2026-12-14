<?php

#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_DbProfilerTestCase extends Doctrine_UnitTestCase
{
    use ProfilerTests;

    private function openProfiledConnection(): Doctrine_Connection
    {
        return Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
    }
}
