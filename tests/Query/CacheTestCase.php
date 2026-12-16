<?php

/*
 *  $Id$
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
 * Doctrine_Query_CacheTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('query')]
#[\PHPUnit\Framework\Attributes\Group('cache')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Query_CacheTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testQueryCacheAcceptsBooleanFlagsAndNull(): void
    {
        foreach ([true, false, null] as $driver) {
            self::assertSame($this->query, $this->query->useQueryCache($driver));
        }
    }

    #[\PHPUnit\Framework\Attributes\TestWith([0])]
    #[\PHPUnit\Framework\Attributes\TestWith([1])]
    public function testQueryCacheRejectsIntegersThatCompareEqualToBooleans(mixed $driver): void
    {
        $this->expectException(Doctrine_Query_Exception::class);
        $this->query->useQueryCache($driver);
    }

    public function testQueryCacheAddsQueryIntoCache(): void
    {
        $cache = $this->_getCacheDriver();

        $q = Doctrine_Query::create()
            ->select('u.id, u.name, p.id')
            ->from('User u')
            ->leftJoin('u.Phonenumber p')
            ->where('u.name = ?', 'walhala')
            ->useQueryCache($cache);

        $coll = $q->execute();

        $this->assertTrue($cache->contains($q->calculateQueryCacheHash()));
        $this->assertCount(0, $coll);

        $coll = $q->execute();

        $this->assertTrue($cache->contains($q->calculateQueryCacheHash()));
        $this->assertCount(0, $coll);
    }

    public function testQueryCacheWorksWithGlobalConfiguration(): void
    {
        $cache = $this->_getCacheDriver();

        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_QUERY_CACHE, $cache);

        $q = Doctrine_Query::create()
            ->select('u.id, u.name, p.id')
            ->from('User u')
            ->leftJoin('u.Phonenumber p');

        $coll = $q->execute();

        $this->assertTrue($cache->contains($q->calculateQueryCacheHash()));
        $this->assertCount(8, $coll);

        $coll = $q->execute();

        $this->assertTrue($cache->contains($q->calculateQueryCacheHash()));
        $this->assertCount(8, $coll);
    }

    public function testResultSetCacheAddsResultSetsIntoCache(): void
    {
        $q = new Doctrine_Query();

        $cache = $this->_getCacheDriver();
        $q->useResultCache($cache)->select('u.name')->from('User u');
        $coll = $q->execute();

        $this->assertTrue($cache->contains($q->calculateResultCacheHash()));
        $this->assertCount(8, $coll);

        $coll = $q->execute();

        $this->assertTrue($cache->contains($q->calculateResultCacheHash()));
        $this->assertCount(8, $coll);
    }

    public function testResultSetCacheSupportsQueriesWithJoins(): void
    {
        $q = new Doctrine_Query();

        $cache = $this->_getCacheDriver();
        $q->useResultCache($cache);
        $q->select('u.name')->from('User u')->leftJoin('u.Phonenumber p');
        $coll = $q->execute();

        $this->assertTrue($cache->contains($q->calculateResultCacheHash()));
        $this->assertCount(8, $coll);

        $coll = $q->execute();

        $this->assertTrue($cache->contains($q->calculateResultCacheHash()));
        $this->assertCount(8, $coll);
    }

    public function testResultSetCacheSupportsPreparedStatements(): void
    {
        $q = new Doctrine_Query();

        $cache = $this->_getCacheDriver();
        $q->useResultCache($cache);
        $q->select('u.name')->from('User u')->leftJoin('u.Phonenumber p')
          ->where('u.id = ?');

        $coll = $q->execute([5]);

        $this->assertInstanceOf(Doctrine_Collection::class, $coll);
        $this->assertEquals(5, $coll[0]->id);
        $this->assertInstanceOf(Doctrine_Record::class, $coll[0]);
        $this->assertInstanceOf(Doctrine_Record::class, $coll[0]->Phonenumber[0]);
        $this->assertTrue($cache->contains($q->calculateResultCacheHash([5])));
        $this->assertCount(1, $coll);
        $coll->free(true);

        $count = $this->conn->count();
        $coll  = $q->execute([5]);
        $this->assertSame($count, $this->conn->count());
        $this->assertInstanceOf(Doctrine_Collection::class, $coll);
        $this->assertCount(1, $coll);
        $this->assertInstanceOf(Doctrine_Record::class, $coll[0]);
        $this->assertEquals(5, $coll[0]->id);

        $other = $q->execute([6]);
        $this->assertSame($count + 1, $this->conn->count());
        $this->assertCount(1, $other);
        $this->assertEquals(6, $other[0]->id);
        $this->assertTrue($cache->contains($q->calculateResultCacheHash([5])));
        $this->assertTrue($cache->contains($q->calculateResultCacheHash([6])));
    }

    public function testUseCacheSupportsBooleanTrueAsParameter(): void
    {
        $q = new Doctrine_Query();

        $cache = $this->_getCacheDriver();
        $this->conn->setAttribute(Doctrine_Core::ATTR_CACHE, $cache);

        $q->useResultCache(true);
        $q->select('u.name')->from('User u')->leftJoin('u.Phonenumber p')
          ->where('u.id = ?');

        $coll = $q->execute([5]);

        $this->assertTrue($cache->contains($q->calculateResultCacheHash([5])));
        $this->assertCount(1, $coll);

        $coll = $q->execute([5]);

        $this->assertTrue($cache->contains($q->calculateResultCacheHash([5])));
        $this->assertCount(1, $coll);

        $this->conn->setAttribute(Doctrine_Core::ATTR_CACHE, null);
    }

    public function testResultCacheLifeSpan(): void
    {
        // initially NULL = not cached
        $q = new Doctrine_Query();
        $this->assertSame(null, $q->getResultCacheLifeSpan());
        $q->free();

        // 0 = cache forever
        $this->manager->setAttribute(Doctrine_Core::ATTR_RESULT_CACHE_LIFESPAN, 0);
        $q = new Doctrine_Query();
        $this->assertSame(0, $q->getResultCacheLifeSpan());
        $q->free();

        $this->manager->setAttribute(Doctrine_Core::ATTR_RESULT_CACHE_LIFESPAN, 3600);
        $q = new Doctrine_Query();
        $this->assertSame(3600, $q->getResultCacheLifeSpan());
        $q->free();

        // test that value set on connection level has precedence
        $this->conn->setAttribute(Doctrine_Core::ATTR_RESULT_CACHE_LIFESPAN, 42);
        $q = new Doctrine_Query();
        $this->assertSame(42, $q->getResultCacheLifeSpan());
        $q->free();

        // test that value set on the query has highest precedence
        $q = new Doctrine_Query();
        $q->useResultCache(true, 1234);
        $this->assertSame(1234, $q->getResultCacheLifeSpan());
        $q->setResultCacheLifeSPan(4321);
        $this->assertSame(4321, $q->getResultCacheLifeSpan());
        $q->free();
    }

    public function testQueryCacheLifeSpan(): void
    {
        // initially NULL = not cached
        $q = new Doctrine_Query();
        $this->assertSame(null, $q->getQueryCacheLifeSpan());
        $q->free();

        // 0 = forever
        $this->manager->setAttribute(Doctrine_Core::ATTR_QUERY_CACHE_LIFESPAN, 0);
        $q = new Doctrine_Query();
        $this->assertSame(0, $q->getQueryCacheLifeSpan());
        $q->free();

        $this->manager->setAttribute(Doctrine_Core::ATTR_QUERY_CACHE_LIFESPAN, 3600);
        $q = new Doctrine_Query();
        $this->assertSame(3600, $q->getQueryCacheLifeSpan());
        $q->free();

        // test that value set on connection level has precedence
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUERY_CACHE_LIFESPAN, 42);
        $q = new Doctrine_Query();
        $this->assertSame(42, $q->getQueryCacheLifeSpan());
        $q->free();

        // test that value set on the query has highest precedence
        $q = new Doctrine_Query();
        $q->setQueryCacheLifeSpan(4321);
        $this->assertSame(4321, $q->getQueryCacheLifeSpan());
        $q->free();
    }

    public function testQueryCacheCanBeDisabledForSingleQuery(): void
    {
        $cache = $this->_getCacheDriver();
        $q     = new Doctrine_Query();
        $q->select('u.name')->from('User u')->leftJoin('u.Phonenumber p')->where('u.name = ?', 'walhala')
                ->useQueryCache(false);

        $coll = $q->execute();

        $this->assertFalse($cache->contains($q->calculateQueryCacheHash()));
        $this->assertCount(0, $coll);

        $coll = $q->execute();

        $this->assertFalse($cache->contains($q->calculateQueryCacheHash()));
        $this->assertCount(0, $coll);
    }

    protected function _getCacheDriver(): Doctrine_Cache_Driver
    {
        return new Doctrine_Cache_Array();
    }
}
