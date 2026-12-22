<?php

/*
 *  $Id: DbTestCase.php 7490 2010-03-29 19:53:27Z jwage $
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 * A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 * OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 * LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 * DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 * THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 * (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 *
 * This software consists of voluntary contributions made by many individuals
 * and is licensed under the LGPL. For more information, see
 * <http://www.doctrine-project.org>.
 */

/**
 * Doctrine_Cache_DbTestCase
 *
 * @package     Doctrine
 * @subpackage  Doctrine_Cache
 * @author      David Abdemoulaie <dave@hobodave.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.2
 * @version     $Revision: 7490 $
 */
#[\PHPUnit\Framework\Attributes\Group('cache')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Cache_DbTestCase extends Doctrine_Cache_AbstractTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        $this->cache = new Doctrine_Cache_Db([
            'connection' => $this->connection,
            'tableName'  => 'd_cache',
        ]);
        $this->cache->createTable();
    }

    protected function _clearCache(): void
    {
        $this->connection->exec('DELETE FROM d_cache');
    }

    protected function _getCacheDriver(): Doctrine_Cache_Driver
    {
        return $this->cache;
    }

    private function cachedUsers(): Doctrine_Query
    {
        return Doctrine_Query::create($this->conn)
            ->from('User u')
            ->where('u.name = ?', 'Hans')
            ->useResultCache($this->cache, 3600, 'hans_query');
    }

    public function testAsResultCache(): void
    {
        $users = $this->cachedUsers()->execute();
        $this->assertCount(1, $users);
        $this->assertSame('Hans', $users[0]->name);
        $this->assertNotEmpty($this->cache->contains('hans_query'));

        $this->conn->exec('UPDATE entity SET name = ? WHERE name = ?', ['Anna', 'Hans']);
        $this->conn->clear();
        $this->assertSame('Hans', $this->cachedUsers()->execute()[0]->name);
        $this->assertCount(0, $this->cachedUsers()->expireResultCache()->execute());
        $this->assertCount(0, $this->cachedUsers()->execute());
    }

    public function testContainsRejectsExpiredEntry(): void
    {
        $this->cache->save('item', 'old', -60);
        $this->assertFalse($this->cache->contains('item'));
        $this->assertSame('old', $this->cache->fetch('item', false));

        $this->cache->save('item', 'new');
        $this->assertNotFalse($this->cache->contains('item'));
        $this->assertSame('new', $this->cache->fetch('item'));
    }

    public function testExpiredEntryCanBeReadExplicitlyAndReplacedWithoutExpiry(): void
    {
        $this->cache->save('item', 'old', -60);
        $this->assertFalse($this->cache->fetch('item'));
        $this->assertSame('old', $this->cache->fetch('item', false));

        $this->cache->save('item', 'new');
        $this->assertSame('new', $this->cache->fetch('item'));
        $this->assertNull($this->conn->fetchOne('SELECT expire FROM d_cache WHERE id = ?', ['item']));
    }

    public function testUpdatingAnEntryCanSetAnExpiry(): void
    {
        $this->cache->save('item', 'old');
        $this->cache->save('item', 'new', -60);
        $this->assertFalse($this->cache->fetch('item'));
        $this->assertSame('new', $this->cache->fetch('item', false));
    }

    public function testSerializedValuesRetainTypesAndBinaryData(): void
    {
        $value = ['bytes' => "\0\xff", 'code' => '007', 'flags' => [false, null, 0, 1.5]];
        $this->cache->save('data', $value);
        $this->assertSame($value, $this->cache->fetch('data'));
    }

    public function testPrefixIsolatesIndividualKeysInSharedTable(): void
    {
        $shop = new Doctrine_Cache_Db(['connection' => $this->conn, 'tableName' => 'd_cache', 'prefix' => 'shop:']);
        $this->cache->save('item', 'default');
        $shop->save('item', 'product');
        $this->assertSame('product', $shop->fetch('item'));
        $this->assertSame('default', $this->cache->fetch('item'));

        $shop->delete('item');
        $this->assertFalse($shop->fetch('item'));
        $this->assertSame('default', $this->cache->fetch('item'));
    }

    public function testCacheWritesRollBackWithTheConnection(): void
    {
        $this->cache->save('existing', 'before');
        $this->conn->beginTransaction();
        $this->cache->save('existing', 'after');
        $this->cache->save('new', 'added');
        $this->assertSame('after', $this->cache->fetch('existing'));
        $this->assertSame('added', $this->cache->fetch('new'));
        $this->conn->rollback();

        $this->assertSame('before', $this->cache->fetch('existing'));
        $this->assertFalse($this->cache->fetch('new'));
    }
}
