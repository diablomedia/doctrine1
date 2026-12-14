<?php

declare(strict_types=1);

#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
final class Doctrine_PagerTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Account');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->conn->exec('INSERT INTO account (amount) VALUES (10), (20), (30), (40), (50)');
    }

    private function pager(): Doctrine_Pager
    {
        $query = $this->query->from('Account a')->where('a.amount >= ?')->orderBy('a.amount');

        return new Doctrine_Pager($query, 1, 2);
    }

    public function testChangedFilterRecountsAndClampsTheCurrentPage(): void
    {
        $pager = $this->pager();
        $pager->execute(array(10));
        self::assertSame(5, $pager->getNumResults());
        self::assertSame(3, $pager->getLastPage());

        $pager->setPage(2);
        $rows = $pager->execute(array(40), Doctrine_Core::HYDRATE_ARRAY);
        self::assertIsArray($rows);
        self::assertSame(2, $pager->getNumResults());
        self::assertSame(1, $pager->getLastPage());
        self::assertSame(1, $pager->getPage());
        self::assertSame(array(40, 50), array_column($rows, 'amount'));

        self::assertSame(array(), $pager->execute(array(60), Doctrine_Core::HYDRATE_ARRAY));
        self::assertSame(0, $pager->getNumResults());
        self::assertSame(1, $pager->getLastPage());
    }

    public function testCountOnlyExecutionRecountsWhenParametersChange(): void
    {
        $pager = $this->pager();
        $pager->executeCount(array(40));
        self::assertSame(2, $pager->getNumResults());
        $pager->executeCount(array(10));
        self::assertSame(5, $pager->getNumResults());
    }

    public function testChangingPagesReusesTheCountForTheSameFilter(): void
    {
        $pager = $this->pager();
        $pager->execute(array(10));
        $queries = $this->conn->count();
        $pager->setPage(3);
        self::assertFalse($pager->getExecuted());
        self::assertTrue($pager->getCountExecuted());
        $rows = $pager->execute(array(10), Doctrine_Core::HYDRATE_ARRAY);
        self::assertIsArray($rows);

        self::assertSame(array(50), array_column($rows, 'amount'));
        self::assertSame($queries + 1, $this->conn->count());
    }

    public function testResizingPagesKeepsTheCountAndRoundsUpTheLastPage(): void
    {
        $pager = new Doctrine_Pager($this->query->from('Account a')->orderBy('a.amount'), 0);
        self::assertSame(1, $pager->getPage());
        self::assertSame(25, $pager->getMaxPerPage());
        self::assertFalse($pager->getCountExecuted());
        $pager->execute();

        $pager->setMaxPerPage(4);
        self::assertFalse($pager->getExecuted());
        self::assertTrue($pager->getCountExecuted());
        $pager->execute();
        self::assertSame(2, $pager->getLastPage());
    }

    public function testExplicitCountParametersTakePrecedenceOverExecutionParameters(): void
    {
        $pager = $this->pager();
        $pager->setCountQueryParams(20);
        self::assertSame(array(20), $pager->getCountQueryParams());
        $pager->executeCount(array(10));
        self::assertSame(4, $pager->getNumResults());
        $queries = $this->conn->count();
        $pager->executeCount(array(40));
        self::assertSame($queries, $this->conn->count());

        $pager->setCountQueryParams(array(50));
        self::assertFalse($pager->getCountExecuted());
        $pager->executeCount(array(40));
        self::assertSame(1, $pager->getNumResults());
    }
}
