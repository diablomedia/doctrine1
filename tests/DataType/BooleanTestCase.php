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
 * Doctrine_DataType_BooleanTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('data_types')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_DataType_BooleanTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('BooleanTest');
        parent::prepareTables();
    }

    public function testSetFalse(): void
    {
        $test             = new BooleanTest();
        $test->is_working = false;

        $this->assertSame(false, $test->is_working);
        $this->assertEquals(Doctrine_Record::STATE_TDIRTY, $test->state());
        $test->save();

        $test->refresh();
        $this->assertSame(false, $test->is_working);
    }

    public function testSetTrue(): void
    {
        $test             = new BooleanTest();
        $test->is_working = true;
        $this->assertSame(true, $test->is_working);
        $test->save();

        $test->refresh();
        $this->assertSame(true, $test->is_working);

        $this->connection->clear();

        $test = $test->getTable()->find($test->id);
        self::assertInstanceOf(BooleanTest::class, $test);
        $this->assertSame(true, $test->is_working);
    }
    private function insertBooleans(): void
    {
        foreach (array(true, false, null) as $value) {
            $test             = new BooleanTest();
            $test->is_working = $value;
            $test->save();
        }
        $this->connection->clear();
    }

    public function testNormalQuerying(): void
    {
        $this->insertBooleans();
        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query('FROM BooleanTest WHERE BooleanTest.is_working = 0');
        self::assertInstanceOf(Doctrine_Collection::class, $ret);
        $this->assertCount(1, $ret);
        $this->assertFalse($ret[0]->is_working);

        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query('FROM BooleanTest WHERE BooleanTest.is_working = 1');

        self::assertInstanceOf(Doctrine_Collection::class, $ret);
        $this->assertCount(1, $ret);
        $this->assertTrue($ret[0]->is_working);
    }
    public function testPreparedQueries(): void
    {
        $this->insertBooleans();
        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query('FROM BooleanTest WHERE BooleanTest.is_working = ?', array(false));
        self::assertInstanceOf(Doctrine_Collection::class, $ret);
        $this->assertCount(1, $ret);
        $this->assertFalse($ret[0]->is_working);

        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query('FROM BooleanTest WHERE BooleanTest.is_working = ?', array(true));
        self::assertInstanceOf(Doctrine_Collection::class, $ret);
        $this->assertCount(1, $ret);
        $this->assertTrue($ret[0]->is_working);
    }
    public function testFetchingWithSmartConversion(): void
    {
        $this->insertBooleans();
        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query('FROM BooleanTest WHERE BooleanTest.is_working = false');
        self::assertInstanceOf(Doctrine_Collection::class, $ret);
        $this->assertCount(1, $ret);
        $this->assertFalse($ret[0]->is_working);

        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query('FROM BooleanTest WHERE BooleanTest.is_working = true');

        self::assertInstanceOf(Doctrine_Collection::class, $ret);
        $this->assertCount(1, $ret);
        $this->assertTrue($ret[0]->is_working);
    }

    public function testNullableBooleansInArrayHydration(): void
    {
        $this->insertBooleans();
        $rows = Doctrine_Query::create($this->conn)
            ->from('BooleanTest b')
            ->orderBy('b.id')
            ->fetchArray();
        self::assertIsArray($rows);

        $this->assertSame(array(true, false, null), array_column($rows, 'is_working'));
        $this->assertSame(array(false, false, false), array_column($rows, 'is_working_notnull'));
    }

    public function testSavingNullValue(): void
    {
        $test             = new BooleanTest();
        $test->is_working = null;

        $this->assertSame(null, $test->is_working);
        $this->assertEquals(Doctrine_Record::STATE_TDIRTY, $test->state());
        $test->save();

        $test->refresh();
        $this->assertSame(null, $test->is_working);

        $test                     = new BooleanTest();
        $test->is_working_notnull = null;

        $this->assertSame(false, $test->is_working_notnull);
        $this->assertEquals(Doctrine_Record::STATE_TDIRTY, $test->state());
        $test->save();

        $test->refresh();
        $this->assertSame(false, $test->is_working_notnull);
    }
}
