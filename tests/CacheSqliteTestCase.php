<?php

#[\PHPUnit\Framework\Attributes\Group('cache')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_CacheSqliteTestCase extends Doctrine_UnitTestCase
{
    private Doctrine_Cache_Db $cache;

    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->cache = new Doctrine_Cache_Db(array('connection' => $this->conn, 'tableName' => 'records'));
        $this->cache->createTable();
    }

    public function testStore(): void
    {
        $record = $this->objTable->find(4);
        self::assertInstanceOf(User::class, $record);
        $this->cache->save('user_4', $record);
        $cached = $this->cache->fetch('user_4');
        $this->assertInstanceOf(User::class, $cached);
        $this->assertEquals($record->toArray(), $cached->toArray());
        $this->assertSame($record->identifier(), $cached->identifier());
    }

    public function testCachedRecordKeepsItsSavedStateAfterAnUpdate(): void
    {
        $user = $this->objTable->find(4);
        self::assertInstanceOf(User::class, $user);
        $original = $user->name;
        $this->cache->save('user_4', $user);
        $user->name = 'Updated';
        $user->save();
        $this->conn->clear();

        $reloaded = $this->objTable->find(4);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertSame('Updated', $reloaded->name);
        $this->assertSame($original, $this->cache->fetch('user_4')->name);
    }

    public function testFetchMultiple(): void
    {
        $this->cache->save('user_4', $this->objTable->find(4));
        $this->cache->save('user_5', $this->objTable->find(5));
        $this->assertEquals(4, $this->cache->fetch('user_4')->id);
        $this->assertEquals(5, $this->cache->fetch('user_5')->id);
        $this->assertFalse($this->cache->fetch('user_6'));
    }

    public function testDeleteMultiple(): void
    {
        $this->cache->save('user_4', 'first');
        $this->cache->save('user_5', 'second');
        $this->cache->save('group_1', 'group');
        $this->assertSame(2, $this->cache->delete('user_*'));
        $this->assertSame('group', $this->cache->fetch('group_1'));
    }

    public function testDelete(): void
    {
        $this->cache->save('user_5', $this->objTable->find(5));
        $this->assertInstanceOf(User::class, $this->cache->fetch('user_5'));
        $this->cache->delete('user_5');
        $this->assertFalse($this->cache->fetch('user_5'));
    }

    public function testFetch(): void
    {
        $this->assertFalse($this->cache->fetch('user_3'));
    }

    public function testCount(): void
    {
        $this->cache->save('user_4', 'first');
        $this->cache->save('user_4', 'updated');
        $this->assertEquals(1, $this->conn->fetchOne('SELECT COUNT(*) FROM records'));
        $this->assertSame('updated', $this->cache->fetch('user_4'));
    }

    public function testSaveStats(): void
    {
        $stats = array(5 => 1, 6 => 1, 7 => 1);
        $this->cache->save('stats', $stats);
        $this->assertSame($stats, $this->cache->fetch('stats'));
        $this->cache->save('stats', array(5 => 3, 6 => 2, 7 => 3));
        $this->assertSame(array(5 => 3, 6 => 2, 7 => 3), $this->cache->fetch('stats'));
    }

    public function testClean(): void
    {
        foreach (range(4, 9) as $id) {
            $this->cache->save('user_' . $id, $this->objTable->find($id));
        }
        $this->assertEquals(6, $this->conn->fetchOne('SELECT COUNT(*) FROM records'));
        $this->assertSame(6, $this->cache->deleteAll());
        $this->assertSame(0, $this->cache->deleteAll());
        $this->assertEquals(0, $this->conn->fetchOne('SELECT COUNT(*) FROM records'));
    }
}
