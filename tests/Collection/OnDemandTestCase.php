<?php

final class Doctrine_Collection_OnDemandTestCase extends PHPUnit\Framework\TestCase
{
    public function testArrayHydrationStopsAtAnEmptyResult(): void
    {
        $hydrator = $this->createStub(Doctrine_Hydrator_Abstract::class);
        $hydrator->method('hydrateResultSet')->willReturn([['id' => 7]], []);
        $rows = new Doctrine_Collection_OnDemand($this->createStub(PDOStatement::class), $hydrator, []);

        self::assertTrue($rows->valid());
        self::assertSame(['id' => 7], $rows->current());
        $rows->next();
        self::assertFalse($rows->valid());
        self::assertNull($rows->current());
    }
}
