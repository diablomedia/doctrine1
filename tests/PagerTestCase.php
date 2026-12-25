<?php

declare(strict_types=1);

#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
final class Doctrine_PagerTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Account'];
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

    public function testLayoutDistinguishesMaskAliasesFromLiteralValues(): void
    {
        $pager = $this->pager();
        $layout = new Doctrine_Pager_Layout($pager, $pager->getRange('sliding', ['chunk' => 2]), '/page/{%page_number}');
        $layout->setTemplate('{%label}: {%number}');
        $layout->addMaskReplacement('number', 'page_number');
        $layout->addMaskReplacement('label', 'page_number', true);

        self::assertSame('page_number: 2', $layout->processPage(['page_number' => 2]));
    }

    public function testDisplayPrintsTheLayoutUnlessAskedToReturnIt(): void
    {
        $pager = $this->pager();
        $pager->execute([10]);
        $layout = new Doctrine_Pager_Layout($pager, $pager->getRange('sliding', ['chunk' => 2]), '/page/{%page_number}');
        $layout->setTemplate('{%page_number}');
        $layout->setSelectedTemplate('[{%page_number}]');
        $layout->setSeparatorTemplate(' | ');

        $this->expectOutputString('[1] | 2');
        self::assertSame('[1] | 2', $layout->display([], true));
        self::assertNull($layout->display());
    }

    public function testSlidingRangeIncludesBothEndsAndExcludesOtherPages(): void
    {
        $pager = $this->pager();
        $pager->execute([10]);
        $range = $pager->getRange('sliding', ['chunk' => 2]);

        self::assertTrue($range->isInRange(1));
        self::assertTrue($range->isInRange(2));
        self::assertFalse($range->isInRange(3));
    }

    public function testChangingExecutionParametersReusesTheCountUntilExplicitlyReset(): void
    {
        $pager = $this->pager();
        $pager->execute([10]);
        self::assertSame(5, $pager->getNumResults());
        self::assertSame(3, $pager->getLastPage());

        $pager->setPage(2);
        // Only an explicit reset invalidates the cached count when the filter changes (#516).
        self::assertSame([], $pager->execute([40], Doctrine_Core::HYDRATE_ARRAY));
        self::assertSame(5, $pager->getNumResults());
        self::assertSame(3, $pager->getLastPage());
        self::assertSame(2, $pager->getPage());

        $pager->setCountQueryParams([40]);
        $rows = $pager->execute([40], Doctrine_Core::HYDRATE_ARRAY);
        self::assertIsArray($rows);
        self::assertSame(2, $pager->getNumResults());
        self::assertSame(1, $pager->getLastPage());
        self::assertSame(1, $pager->getPage());
        self::assertSame([40, 50], array_column($rows, 'amount'));

        $pager->setCountQueryParams([60]);
        self::assertSame([], $pager->execute([60], Doctrine_Core::HYDRATE_ARRAY));
        self::assertSame(0, $pager->getNumResults());
        self::assertSame(1, $pager->getLastPage());
    }

    public function testCountOnlyExecutionCachesTheCountUntilExplicitlyReset(): void
    {
        $pager = $this->pager();
        $pager->executeCount([40]);
        self::assertSame(2, $pager->getNumResults());
        $queries = $this->conn->count();
        $pager->executeCount([10]);
        self::assertSame(2, $pager->getNumResults());
        self::assertSame($queries, $this->conn->count());

        $pager->setCountQueryParams([10]);
        $pager->executeCount();
        self::assertSame(5, $pager->getNumResults());
    }

    public function testChangingPagesReusesTheCountForTheSameFilter(): void
    {
        $pager = $this->pager();
        $pager->execute([10]);
        $queries = $this->conn->count();
        $pager->setPage(3);
        self::assertFalse($pager->getExecuted());
        self::assertTrue($pager->getCountExecuted());
        $rows = $pager->execute([10], Doctrine_Core::HYDRATE_ARRAY);
        self::assertIsArray($rows);

        self::assertSame([50], array_column($rows, 'amount'));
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

    public function testCustomCountQueryWithEmptyParametersOverridesTheMainQuery(): void
    {
        $pager = $this->pager();
        self::assertSame($pager->getQuery(), $pager->getCountQuery());
        self::assertSame([10], $pager->getCountQueryParams([10]));

        $count = $this->conn->getTable('Account')->createQuery('a')->where('a.amount > 30');
        $pager->setCountQuery($count, []);
        self::assertSame($count, $pager->getCountQuery());
        self::assertSame([], $pager->getCountQueryParams([10]));
        $pager->executeCount([10]);
        self::assertSame(2, $pager->getNumResults());
    }

    public function testExplicitCountParametersTakePrecedenceOverExecutionParameters(): void
    {
        $pager = $this->pager();
        $pager->setCountQueryParams(20);
        self::assertSame([20], $pager->getCountQueryParams());
        $pager->executeCount([10]);
        self::assertSame(4, $pager->getNumResults());
        $queries = $this->conn->count();
        $pager->executeCount([40]);
        self::assertSame($queries, $this->conn->count());

        $pager->setCountQueryParams([50]);
        self::assertFalse($pager->getCountExecuted());
        $pager->executeCount([40]);
        self::assertSame(1, $pager->getNumResults());
    }

    public function testSlidingRangeShiftsBackAtTheLastPage(): void
    {
        $pager = $this->pager();
        $pager->setMaxPerPage(1);
        $pager->setPage(5);
        $pager->execute([10]);
        self::assertEquals([3, 4, 5], $pager->getRange('sliding', ['chunk' => 3])->rangeAroundPage());
        self::assertSame(4, $pager->getPreviousPage());
        self::assertSame(5, $pager->getNextPage());
        self::assertTrue($pager->haveToPaginate());
    }

    public function testSlidingRangeRequiresAnExecutedPager(): void
    {
        $range = $this->pager()->getRange('sliding', ['chunk' => 3]);
        $this->expectException(Doctrine_Pager_Exception::class);
        $range->rangeAroundPage();
    }
}
