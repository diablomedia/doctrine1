<?php

#[\PHPUnit\Framework\Attributes\Group('cache')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Cache_QuerySqliteTestCase extends Doctrine_UnitTestCase
{
    private Doctrine_Cache_Db $cache;

    public function prepareTables(): void
    {
        $this->tables = array();
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->cache = new Doctrine_Cache_Db(array('connection' => $this->conn, 'tableName' => 'queries'));
        $this->cache->createTable();
    }

    public function testStore(): void
    {
        $this->cache->save(md5('SELECT * FROM user'), array(array('name' => 'Jack Daniels')), 60);
        $this->assertEquals(1, $this->conn->fetchOne('SELECT COUNT(*) FROM queries'));

        $this->cache->save(md5('SELECT * FROM group'), array(array('name' => 'Drinkers club')), 60);

        $md5    = md5('SELECT * FROM user');
        $result = $this->cache->fetch($md5);
        $this->assertEquals(array(array('name' => 'Jack Daniels')), $result);

        $md5    = md5('SELECT * FROM group');
        $result = $this->cache->fetch($md5);
        $this->assertEquals(array(array('name' => 'Drinkers club')), $result);

        $this->assertEquals(2, $this->conn->fetchOne('SELECT COUNT(*) FROM queries'));

        $this->cache->delete($md5);
        $this->assertFalse($this->cache->fetch($md5));
        $this->assertSame(array(array('name' => 'Jack Daniels')), $this->cache->fetch(md5('SELECT * FROM user')));
        $this->assertEquals(1, $this->conn->fetchOne('SELECT COUNT(*) FROM queries'));

        $this->cache->deleteAll();
        $this->assertEquals(0, $this->conn->fetchOne('SELECT COUNT(*) FROM queries'));
    }
}
