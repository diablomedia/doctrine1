<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('database')]
final class MysqlSessionTest extends TestCase
{
    private Doctrine_Connection_Mysql $first;
    private Doctrine_Connection_Mysql $second;

    protected function setUp(): void
    {
        $first = Doctrine_Manager::connection(Doctrine_TestDatabase::connect('mysql'), 'first');
        self::assertInstanceOf(Doctrine_Connection_Mysql::class, $first);
        $this->first = $first;
        $second      = Doctrine_Manager::getInstance()->openConnection(Doctrine_TestDatabase::connect('mysql'), 'second', false);
        self::assertInstanceOf(Doctrine_Connection_Mysql::class, $second);
        $this->second = $second;
        $this->second->setAttribute(Doctrine_Core::ATTR_EXPORT, Doctrine_Core::EXPORT_NONE);
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::resetInstance();
    }

    public function testRecordLockChangesHandsAcrossSessions(): void
    {
        Doctrine_TestDatabase::prepareTables($this->first, array('Email', 'Entity'));
        $user       = new User();
        $user->name = 'Hans';
        $user->save();
        $other = $this->second->getTable('User')->find($user->id);

        $first  = new Doctrine_Locking_Manager_Pessimistic($this->first);
        $second = new Doctrine_Locking_Manager_Pessimistic($this->second);
        self::assertTrue($first->getLock($user, 'alice'));
        self::assertSame('alice', $second->getLockOwner($other));
        self::assertFalse($second->getLock($other, 'bob'));
        self::assertFalse($second->releaseLock($other, 'bob'));
        self::assertTrue($first->releaseLock($user, 'alice'));
        self::assertTrue($second->getLock($other, 'bob'));
        self::assertSame('bob', $first->getLockOwner($user));
    }

    #[Group('cache')]
    public function testCacheUpdateIsVisibleToAnotherSessionOnlyAfterCommit(): void
    {
        Doctrine_TestDatabase::prepareTables($this->first, array());
        $writer = new Doctrine_Cache_Db(array('connection' => $this->first, 'tableName' => 'd_cache'));
        $reader = new Doctrine_Cache_Db(array('connection' => $this->second, 'tableName' => 'd_cache'));
        $writer->createTable();
        $writer->save('item', 'before');

        $this->first->beginTransaction();
        $writer->save('item', 'after');
        self::assertSame('after', $writer->fetch('item'));
        self::assertSame('before', $reader->fetch('item'));
        $this->first->commit();
        self::assertSame('after', $reader->fetch('item'));
    }
}
