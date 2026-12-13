<?php
class Doctrine_DbProfilerTestCase extends Doctrine_UnitTestCase
{
    use ProfilerTests;

    private function openProfiledConnection(): Doctrine_Connection
    {
        $pdo = class_exists(Pdo\Sqlite::class) ? Pdo\Sqlite::class : PDO::class;
        return Doctrine_Manager::connection(new $pdo('sqlite::memory:'));
    }
}
