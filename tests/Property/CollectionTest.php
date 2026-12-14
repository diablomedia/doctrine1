<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../models/Account.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
final class CollectionTest extends TestCase
{
    use TestTrait;

    private Doctrine_Table $table;
    private array $records = array();

    protected function setUp(): void
    {
        $connection = Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
        Doctrine_TestDatabase::prepareTables($connection, array(Account::class));
        $this->table = $connection->getTable(Account::class);
        for ($i = 0; $i < 8; ++$i) {
            $connection->insert($this->table, array('amount' => $i));
        }
        $this->records = $this->table->createQuery('a')->orderBy('a.amount')->execute()->getData();
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::getInstance()->closeConnection($this->table->getConnection());
    }

    private function collection(array $indices): Doctrine_Collection
    {
        $collection = new Doctrine_Collection($this->table);
        foreach ($indices as $index) {
            $collection->add($this->records[$index]);
        }
        return $collection;
    }

    private function recordsAt(array $indices): array
    {
        return array_map(fn (int $index): Doctrine_Record => $this->records[$index], $indices);
    }

    public function testDiffsTrackMembershipAcrossReorderingAndDuplicates(): void
    {
        $indices = Generators::seq(Generators::elements(array_keys($this->records)));
        $this->forAll($indices, $indices)->then(function (array $before, array $after): void {
            $collection = $this->collection($before);
            self::assertInstanceOf(Doctrine_Collection::class, $collection);
            $collection->takeSnapshot();
            $collection->clear();
            foreach ($after as $index) {
                $collection->add($this->records[$index]);
            }

            $original = array_values(array_unique($before));
            $current  = array_values(array_unique($after));
            self::assertSame($this->recordsAt($original), $collection->getSnapshot());
            self::assertSame($this->recordsAt($current), $collection->getData());
            self::assertSame($this->recordsAt(array_diff($original, $current)), $collection->getDeleteDiff());
            self::assertSame($this->recordsAt(array_diff($current, $original)), $collection->getInsertDiff());
        });
    }

    public function testMergePreservesFirstOccurrenceOrderAndIsIdempotent(): void
    {
        $indices = Generators::seq(Generators::elements(array_keys($this->records)));
        $this->forAll($indices, $indices)->then(function (array $left, array $right): void {
            $target = $this->collection($left);
            self::assertInstanceOf(Doctrine_Collection::class, $target);
            $source   = $this->collection($right);
            $order    = array_values(array_unique(array(...$left, ...$right)));
            $expected = $this->recordsAt($order);

            $target->merge($source);
            self::assertSame($expected, $target->getData());
            $target->merge($source);
            self::assertSame($expected, $target->getData());
        });
    }
}
