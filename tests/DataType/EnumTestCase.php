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
 * Doctrine_DataType_EnumTestCase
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
class Doctrine_DataType_EnumTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('EnumTest', 'EnumTest2', 'EnumTest3');
        parent::prepareTables();
    }

    public function testParameterConversion(): void
    {
        $test         = new EnumTest();
        $test->status = 'open';
        $this->assertEquals('open', $test->status);
        $test->save();

        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query("FROM EnumTest WHERE EnumTest.status = 'open'");
        $this->assertCount(1, $ret);
    }

    public function testUpdate(): void
    {
        $test         = new EnumTest2();
        $test->status = 'open';
        $this->assertEquals('open', $test->status);
        $test->save();

        $test_update = Doctrine_Core::getTable('EnumTest2')->find(1);
        self::assertInstanceOf(EnumTest2::class, $test_update);
        $test_update->status = 'verified';
        $this->assertEquals('verified', $test_update->status);
        $test_update->save();
        $this->connection->clear();
        $reloaded = $test->getTable()->find($test->id);
        self::assertInstanceOf(EnumTest2::class, $reloaded);
        $this->assertSame('verified', $reloaded->status);
    }

    private function insertOpenRecord(EnumTest|EnumTest2 $record): void
    {
        $record->status = 'open';
        $record->save();
        $this->connection->clear();
    }

    public function testDqlUpdate(): void
    {
        $this->insertOpenRecord(new EnumTest2());
        $query = new Doctrine_Query($this->connection);
        $query->update('EnumTest2 u')
            ->set('u.status', '?', 'verified');

        $this->assertEquals('UPDATE enum_test2 SET status = ?', $query->getSqlQuery());

        $this->assertSame(1, $query->execute());

        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query("FROM EnumTest2 WHERE EnumTest2.status = 'verified'");
        $this->assertCount(1, $ret);
    }

    private function insertAllStatuses(): void
    {
        foreach (array('open', 'verified', 'closed') as $status) {
            $record         = new EnumTest();
            $record->status = $status;
            $record->save();
        }
        $this->connection->clear();
    }

    public function testParameterConversionInCount(): void
    {
        $this->insertAllStatuses();
        $query = new Doctrine_Query($this->connection);
        $ret   = $query->parseDqlQuery("FROM EnumTest WHERE EnumTest.status = 'open'")
          ->count();
        $this->assertEquals(1, $ret);

        $query = new Doctrine_Query($this->connection);
        $ret   = $query->parseDqlQuery('FROM EnumTest WHERE EnumTest.status = ?')
          ->count(array('open'));
        $this->assertEquals(1, $ret);
    }

    public function testInAndNotIn(): void
    {
        $this->insertAllStatuses();
        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query("FROM EnumTest WHERE EnumTest.status IN ('open')");
        self::assertInstanceOf(Doctrine_Collection::class, $ret);
        $this->assertCount(1, $ret);
        $this->assertSame('open', $ret[0]->status);

        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query("FROM EnumTest WHERE EnumTest.status NOT IN ('verified', 'closed')");
        self::assertInstanceOf(Doctrine_Collection::class, $ret);
        $this->assertCount(1, $ret);
        $this->assertSame('open', $ret[0]->status);
    }

    public function testExpressionComposition(): void
    {
        $this->insertOpenRecord(new EnumTest());
        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query("FROM EnumTest e WHERE e.id > 0 AND (e.status != 'closed' OR e.status = 'verified')");
        $this->assertCount(1, $ret);
    }

    public function testNotEqual(): void
    {
        $this->insertOpenRecord(new EnumTest());
        $query = new Doctrine_Query($this->connection);
        $ret   = $query->query("FROM EnumTest WHERE EnumTest.status != 'closed'");
        $this->assertCount(1, $ret);
    }

    public function testEnumType(): void
    {
        $enum         = new EnumTest();
        $enum->status = 'open';
        $this->assertEquals('open', $enum->status);
        $enum->save();
        $this->assertEquals('open', $enum->status);
        $enum->refresh();
        $this->assertEquals('open', $enum->status);

        $enum->status = 'closed';

        $this->assertEquals('closed', $enum->status);

        $enum->save();
        $this->assertEquals('closed', $enum->status);
        $this->assertTrue(is_numeric($enum->id));
        $enum->refresh();
        $this->assertEquals('closed', $enum->status);
    }

    public function testEnumTypeWithCaseConversion(): void
    {
        $this->conn->setAttribute(PDO::ATTR_CASE, PDO::CASE_UPPER);

        $enum = new EnumTest();

        $enum->status = 'open';
        $this->assertEquals('open', $enum->status);

        $enum->save();
        $this->assertEquals('open', $enum->status);

        $enum->refresh();
        $this->assertEquals('open', $enum->status);

        $enum->status = 'closed';

        $this->assertEquals('closed', $enum->status);

        $enum->save();
        $this->assertEquals('closed', $enum->status);

        $enum->refresh();
        $this->assertEquals('closed', $enum->status);

        $this->conn->setAttribute(PDO::ATTR_CASE, PDO::CASE_NATURAL);
    }

    public function testFailingRefresh(): void
    {
        $this->insertOpenRecord(new EnumTest());
        $enum = $this->connection->getTable('EnumTest')->find(1);
        self::assertInstanceOf(EnumTest::class, $enum);

        $this->conn->exec('DELETE FROM enum_test WHERE id = 1');

        $this->expectException(Doctrine_Record_Exception::class);
        $enum->refresh();
    }

    public function testEnumFetchArray(): void
    {
        $this->insertOpenRecord(new EnumTest());
        $q = new Doctrine_Query();
        $q->select('e.*')
          ->from('EnumTest e')
          ->limit(1);
        $ret = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertSame('open', $ret[0]['status']);
    }

    public function testLiteralEnumValueConversionSupportsJoins(): void
    {
        $related       = new EnumTest3();
        $related->text = 'match';
        $related->save();

        $record         = new EnumTest();
        $record->status = 'verified';
        $record->text   = $related->text;
        $record->save();
        $this->insertOpenRecord(new EnumTest());

        $q    = new Doctrine_Query($this->connection);
        $rows = $q->addSelect('e.*')
          ->addSelect('e3.*')
          ->from('EnumTest e')
          ->leftJoin('e.Enum3 e3')
          ->where("e.status = 'verified'")
          ->fetchArray();

        $this->assertCount(1, $rows);
        $this->assertSame('verified', $rows[0]['status']);
        $this->assertSame('match', $rows[0]['Enum3'][0]['text']);

        $this->assertEquals("SELECT e.id AS e__id, e.status AS e__status, e.text AS e__text, e2.text AS e2__text FROM enum_test e LEFT JOIN enum_test3 e2 ON e.text = e2.text WHERE (e.status = 'verified')", $q->getSqlQuery());
    }

    public function testInvalidValueErrors(): void
    {
        $orig = Doctrine_Manager::getInstance()->getAttribute(Doctrine_Core::ATTR_VALIDATE);
        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        try {
            $test         = new EnumTest();
            $test->status = 'opeerertn';
            $test->save();
            $this->fail();
        } catch (Doctrine_Validator_Exception $e) {
            $this->assertContains('enum', $test->errorStack()['status']);
            $this->assertCount(0, $test->getTable());
        } finally {
            Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_VALIDATE, $orig);
        }
    }
}
