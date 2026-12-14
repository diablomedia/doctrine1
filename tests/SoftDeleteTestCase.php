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
 * Doctrine_SoftDeleteTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('behaviors')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_SoftDeleteTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('SoftDeleteTest');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_USE_DQL_CALLBACKS, true);
    }

    public function testDoctrineRecordDeleteSetsFlag(): void
    {
        $test            = new SoftDeleteTest();
        $test->name      = 'test';
        $test->something = 'test';
        $test->save();
        $test->delete();
        $this->assertTrue(strtotime($test->deleted_at) > 0);
        $this->assertSame($test->deleted_at, $this->conn->fetchOne('SELECT deleted_at FROM soft_delete_test'));
        $test->free();
        $this->conn->clear();
        $this->assertCount(0, $this->conn->query('FROM SoftDeleteTest'));
    }

    public function testHardDeleteRemovesOnlyTheRequestedRow(): void
    {
        $table = $this->conn->getTable('SoftDeleteTest');
        $first = $table->create(array('name' => 'first', 'something' => 'a'));
        self::assertInstanceOf(SoftDeleteTest::class, $first);
        $first->save();
        $second = $table->create(array('name' => 'second', 'something' => 'b'));
        $second->save();

        $first->hardDelete();
        $second->delete();
        $this->conn->clear();

        $this->assertSame(array('second'), $this->conn->fetchColumn('SELECT name FROM soft_delete_test'));
        $this->assertCount(0, $this->conn->query('FROM SoftDeleteTest'));
    }

    public function testDoctrineQueryIsFilteredWithDeleteFlagCondition(): void
    {
        $q = Doctrine_Query::create()
                    ->from('SoftDeleteTest s')
                    ->where('s.name = ?', array('test'));

        $this->assertEquals('SELECT s.name AS s__name, s.something AS s__something, s.deleted_at AS s__deleted_at FROM soft_delete_test s WHERE (s.name = ? AND (s.deleted_at IS NULL))', $q->getSqlQuery());
        $params = $q->getFlattenedParams();
        $this->assertCount(1, $params);
        $this->assertEquals('test', $params[0]);

        $test = $q->fetchOne();
        $this->assertFalse($test);
    }

    public function testTicket1132(): void
    {
        $test            = new SoftDeleteTest();
        $test->name      = 'test1';
        $test->something = 'test2';
        $test->save();

        $q = Doctrine_Query::create()
                ->from('SoftDeleteTest s')
                ->addWhere('s.name = ?')
                ->addWhere('s.something = ?');

        $results = $q->execute(array('test1', 'test2'));
        $this->assertEquals('SELECT s.name AS s__name, s.something AS s__something, s.deleted_at AS s__deleted_at FROM soft_delete_test s WHERE (s.name = ? AND s.something = ? AND (s.deleted_at IS NULL))', $q->getSqlQuery());
        $this->assertEquals(array('test1', 'test2'), $q->getFlattenedParams(array('test1', 'test2')));
        $this->assertCount(1, $results);
    }

    // Test Doctrine_Query::count() applies dql hooks
    public function testTicket1170(): void
    {
        $table = $this->conn->getTable('SoftDeleteTest');
        $table->create(array('name' => 'test1', 'something' => 'test2'))->save();
        $table->create(array('name' => 'keep', 'something' => 'other'))->save();
        $this->conn->clear();

        Doctrine_Query::create()->delete('SoftDeleteTest s')->where('s.name = ?', 'test1')->execute();
        $this->assertSame(array('test1'), $this->conn->fetchColumn('SELECT name FROM soft_delete_test WHERE deleted_at IS NOT NULL'));
        $this->assertSame(array('keep'), array_column($this->conn->query('FROM SoftDeleteTest')->getData(), 'name'));

        $q = Doctrine_Query::create()
                ->from('SoftDeleteTest s')
                ->addWhere('s.name = ?', 'test1')
                ->addWhere('s.something = ?', 'test2');

        $this->assertEquals('SELECT COUNT(*) AS num_results FROM soft_delete_test s WHERE s.name = ? AND s.something = ? AND (s.deleted_at IS NULL)', $q->getCountSqlQuery());
        $this->assertEquals(0, $q->count());
    }
}
