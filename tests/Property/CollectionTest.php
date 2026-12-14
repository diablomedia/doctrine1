<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class CollectionTest extends TestCase
{
    use TestTrait;

    private Doctrine_Table $table;
    private array $records = [];

    protected function setUp(): void
    {
        $connection = Doctrine_Manager::connection(Doctrine_TestDatabase::connect());
        Doctrine_TestDatabase::prepareTables($connection, [Account::class]);
        $this->table = $connection->getTable(Account::class);
        for ($i = 0; $i < 8; ++$i) {
            $connection->insert($this->table, ['amount' => $i]);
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
        return array_map(fn(int $index): Doctrine_Record => $this->records[$index], $indices);
    }

    private static function assertSameMembers(array $expected, array $actual, string $context): void
    {
        // Preserve keys and identity without dumping the entire ORM graph on failure.
        self::assertSame(array_map('spl_object_id', $expected), array_map('spl_object_id', $actual), $context);
    }

    public function testKeyedCollectionsTrackEditsSinceTheLatestSnapshot(): void
    {
        $keys = array_keys($this->records);
        $histories = DoctrineGenerators::operations(['add', 'remove', 'merge', 'clear', 'snapshot'], $keys, $keys);
        $this->forAll($histories)->withMaxSize(36)->then(function (array $operations): void {
            // The fixture's amount equals its index, including the valid key zero.
            $collection = new Doctrine_Collection($this->table, 'amount');
            $members    = [];
            $snapshot   = [];
            $history    = json_encode($operations, JSON_THROW_ON_ERROR);
            foreach ($operations as $position => [$action, $first, $second]) {
                $context = "Step $position in $history";
                switch ($action) {
                    case 'add':
                        self::assertSame(! isset($members[$first]), $collection->add($this->records[$first]), $context);
                        $members[$first] = $this->records[$first];
                        break;
                    case 'remove':
                        if (isset($members[$first])) {
                            self::assertSame($members[$first], $collection->remove($first), $context);
                            unset($members[$first]);
                        }
                        break;
                    case 'merge':
                        $collection->merge($this->collection([$first, $second]));
                        $members += [$first => $this->records[$first], $second => $this->records[$second]];
                        break;
                    case 'clear':
                        $collection->clear();
                        $members = [];
                        break;
                    case 'snapshot':
                        $collection->takeSnapshot();
                        $snapshot = $members;
                        break;
                }

                self::assertSameMembers($members, $collection->getData(), "$context (members)");
                self::assertSameMembers($snapshot, $collection->getSnapshot(), "$context (snapshot)");
                self::assertSameMembers(array_diff_key($members, $snapshot), $collection->getInsertDiff(), "$context (inserts)");
                self::assertSameMembers(array_diff_key($snapshot, $members), $collection->getDeleteDiff(), "$context (deletes)");
                self::assertSame(isset($members[$first]), $collection->contains($first), $context);
                self::assertSame(isset($members[$first]) ? $first : false, $collection->search($this->records[$first]), $context);
            }
        });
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
            $order    = array_values(array_unique([...$left, ...$right]));
            $expected = $this->recordsAt($order);

            $target->merge($source);
            self::assertSame($expected, $target->getData());
            $target->merge($source);
            self::assertSame($expected, $target->getData());
        });
    }
}
