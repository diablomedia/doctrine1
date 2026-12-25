<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class FlushOrderPropertyTest extends TestCase
{
    use TestTrait;

    private Doctrine_Connection $connection;

    protected function setUp(): void
    {
        $this->connection = Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::getInstance()->closeConnection($this->connection);
    }

    // Different valid orders are possible for independent components.
    private function flushOrders(array $names): array
    {
        $work = $this->connection->unitOfWork;
        $order = $work->buildFlushTree($names);
        $mixed = [];
        foreach ($names as $name) {
            $mixed[] = $this->connection->getTable($name);
            $mixed[] = $name;
        }
        return [$order, $work->buildFlushTree($mixed)];
    }

    public function testForeignKeysFollowTheirParentsRegardlessOfInputOrder(): void
    {
        $parentsFirst = [Forum_Category::class, Forum_Board::class, Forum_Thread::class, Forum_Entry::class];
        $this->forAll(Generators::seq(Generators::elements($parentsFirst)))->withMaxSize(12)
            ->then(function (array $names) use ($parentsFirst): void {
                foreach ($this->flushOrders($names) as $order) {
                    self::assertIsList($order);
                    self::assertEqualsCanonicalizing(array_unique($names), $order);
                    // Missing intermediate tables leave independent components unordered.
                    $positions = array_flip($order);
                    $parent = null;
                    foreach ($parentsFirst as $child) {
                        if ($parent !== null && isset($positions[$child], $positions[$parent])) {
                            self::assertLessThan($positions[$child], $positions[$parent]);
                        }
                        $parent = $child;
                    }
                }
            });
    }

    public function testAllThreeReferencedCodesPrecedeTheirRate(): void
    {
        $models = [RateN::class, PolicyCodeN::class, CoverageCodeN::class, LiabilityCodeN::class];
        $this->forAll(Generators::seq(Generators::elements($models)))->withMaxSize(10)
            ->then(function (array $names) use ($models): void {
                foreach ($this->flushOrders([...$names, ...$models]) as $order) {
                    self::assertEqualsCanonicalizing($models, $order);
                    self::assertSame(RateN::class, $order[3]);
                }
            });
    }

    public function testAssociationTablesFollowBothEndpointsExactlyOnce(): void
    {
        $this->forAll(Generators::seq(Generators::elements(Task::class, 'Resource', Assignment::class)))
            ->withMaxSize(10)->then(function (array $names): void {
                foreach ($this->flushOrders([...$names, Task::class, 'Resource']) as $order) {
                    self::assertEqualsCanonicalizing([Task::class, 'Resource', Assignment::class], $order);
                    self::assertSame(Assignment::class, $order[2]);
                }
            });
    }

    public function testSharedEndpointsBringInBothAssociationTables(): void
    {
        $models = [Task::class, 'Resource', ResourceType::class];
        // At least one of the two join tables must be inferred from its endpoints.
        $this->forAll(Generators::seq(Generators::elements([...$models, Assignment::class])))->withMaxSize(10)
            ->then(function (array $names) use ($models): void {
                foreach ($this->flushOrders([...$names, ...$models]) as $order) {
                    self::assertEqualsCanonicalizing([...$models, Assignment::class, ResourceReference::class], $order);
                    $positions = array_flip($order);
                    foreach ([Assignment::class => Task::class, ResourceReference::class => ResourceType::class] as $link => $other) {
                        self::assertLessThan($positions[$link], $positions['Resource']);
                        self::assertLessThan($positions[$link], $positions[$other]);
                    }
                }
            });
    }
}
