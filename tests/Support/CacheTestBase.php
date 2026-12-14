<?php
/*
 *  $Id: AbstractTestCase.php 7490 2010-03-29 19:53:27Z jwage $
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
 * Doctrine_Cache_AbstractTestCase
 *
 * @package     Doctrine
 * @subpackage  Doctrine_Cache
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision: 7490 $
 */
abstract class Doctrine_Cache_AbstractTestCase extends Doctrine_UnitTestCase
{
    /** @var Doctrine_Cache_Driver */
    protected $cache;

    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $user       = new User();
        $user->name = 'Hans';
        $user->save();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testAsResultCache(): void
    {
        $this->_clearCache();
        $cache = $this->_getCacheDriver();

        $this->conn->setAttribute(Doctrine_Core::ATTR_RESULT_CACHE, $cache);

        for ($i = 0; $i < 10; $i++) {
            $u = Doctrine_Query::create()
                ->from('User u')
                ->addWhere('u.name = ?', array('Hans'))
                ->useResultCache($cache, 3600, 'hans_query')
                ->execute();

            $this->assertEquals(1, count($u));
            $this->assertEquals('Hans', $u[0]->name);

            if ($i == 0) {
                // Store where we're at with query count
                // as it should not increase after this initial
                // run of the loop
                $queryCount = $this->conn->count();
            }
        }

        // Query count should not have changed after first loop run
        $this->assertEquals($queryCount, $this->conn->count());
        $this->assertNotEmpty($cache->contains('hans_query'));
    }

    public function testCacheCore(): void
    {
        $this->_clearCache();
        $cache = $this->_getCacheDriver();

        $object = 'test_data';
        $cache->save('foo', $object, 3600);
        $this->assertNotEmpty($cache->contains('foo'));

        $this->assertEquals('test_data', $cache->fetch('foo'));

        $cache->delete('foo');
        $this->assertFalse($cache->contains('foo'));
    }

    public function testDeleteByPrefix(): void
    {
        $this->_clearCache();
        $cache = $this->_getCacheDriver();

        $object = 'test_data';
        $cache->save('prefix_foo', $object, 3600);
        $cache->save('prefix_bar', $object, 3600);
        $cache->save('foo', $object, 3600);

        $cache->deleteByPrefix('prefix_');
        $this->assertFalse($cache->contains('prefix_foo'));
        $this->assertFalse($cache->contains('prefix_bar'));
        $this->assertNotEmpty($cache->contains('foo'));
    }

    public function testDeleteBySuffix(): void
    {
        $this->_clearCache();
        $cache = $this->_getCacheDriver();

        $object = 'test_data';
        $cache->save('foo_suffix', $object, 3600);
        $cache->save('bar_suffix', $object, 3600);
        $cache->save('foo', $object, 3600);

        $cache->deleteBySuffix('_suffix');
        $this->assertFalse($cache->contains('foo_suffix'));
        $this->assertFalse($cache->contains('bar_suffix'));
        $this->assertNotEmpty($cache->contains('foo'));
    }

    public function testDeleteByRegex(): void
    {
        $this->_clearCache();
        $cache = $this->_getCacheDriver();

        $object = 'test_data';
        $cache->save('foo_match_me', $object, 3600);
        $cache->save('bar_match_me', $object, 3600);
        $cache->save('foo', $object, 3600);

        $cache->deleteByRegex('/match/');
        $this->assertFalse($cache->contains('foo_match_me'));
        $this->assertFalse($cache->contains('bar_match_me'));
        $this->assertNotEmpty($cache->contains('foo'));
    }

    abstract protected function _clearCache(): void;
    abstract protected function _getCacheDriver(): Doctrine_Cache_Driver;
}
