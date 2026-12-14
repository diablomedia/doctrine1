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
 * Doctrine_ClassTableInheritanceTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('inheritance')]
class Doctrine_ClassTableInheritanceTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('CTITest', 'CTITestOneToManyRelated', 'NoIdTestParent', 'NoIdTestChild');
        parent::prepareTables();
    }
    public function prepareData(): void
    {
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testClassTableInheritanceIsTheDefaultInheritanceType(): void
    {
        $class = new CTITest();

        $table = $class->getTable();

        $this->assertEquals(array('CTITestParent2', 'CTITestParent3'), $table->getOption('joinedParents'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testExportGeneratesAllInheritedTables(): void
    {
        $sql = $this->conn->export->exportClassesSql(array('CTITest', 'CTITestOneToManyRelated', 'NoIdTestParent', 'NoIdTestChild'));

        $expected = $this->conn instanceof Doctrine_Connection_Mysql ? array(
            'CREATE TABLE no_id_test_parent (myid BIGINT AUTO_INCREMENT, name TEXT, PRIMARY KEY(myid)) ENGINE = INNODB',
            'CREATE TABLE no_id_test_child (myid BIGINT, child_column TEXT, PRIMARY KEY(myid)) ENGINE = INNODB',
            'CREATE TABLE c_t_i_test_parent4 (id BIGINT, age INT, PRIMARY KEY(id)) ENGINE = INNODB',
            'CREATE TABLE c_t_i_test_parent3 (id BIGINT, added BIGINT, PRIMARY KEY(id)) ENGINE = INNODB',
            'CREATE TABLE c_t_i_test_parent2 (id BIGINT AUTO_INCREMENT, name VARCHAR(200), verified TINYINT(1), PRIMARY KEY(id)) ENGINE = INNODB',
        ) : array(
            'CREATE TABLE no_id_test_parent (myid INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)',
            'CREATE TABLE no_id_test_child (myid INTEGER, child_column TEXT, PRIMARY KEY(myid))',
            'CREATE TABLE c_t_i_test_parent4 (id INTEGER, age INTEGER, PRIMARY KEY(id))',
            'CREATE TABLE c_t_i_test_parent3 (id INTEGER, added INTEGER, PRIMARY KEY(id))',
            'CREATE TABLE c_t_i_test_parent2 (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(200), verified INTEGER)',
        );
        $this->assertSame($expected, array_slice($sql, 0, count($expected)));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testInheritedPropertiesGetOwnerFlags(): void
    {
        $class = new CTITest();

        $table = $class->getTable();

        $columns = $table->getColumns();

        $this->assertEquals('CTITestParent2', $columns['verified']['owner']);
        $this->assertEquals('CTITestParent2', $columns['name']['owner']);
        $this->assertEquals('CTITestParent3', $columns['added']['owner']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNewlyCreatedRecordsHaveInheritedPropertiesInitialized(): void
    {
        $profiler = new Doctrine_Connection_Profiler();

        $this->conn->addListener($profiler);

        $record = new CTITest();

        $this->assertEquals(array('id'                         => null,
                                                    'age'      => null,
                                                    'name'     => null,
                                                    'verified' => null,
                                                    'added'    => null), $record->toArray());

        $record->age      = 13;
        $record->name     = 'Jack Daniels';
        $record->verified = true;
        $record->added    = time();
        $record->save();

        // pop the commit event
        $profiler->pop();
        $this->assertEquals('INSERT INTO c_t_i_test_parent4 (age, id) VALUES (?, ?)', $profiler->pop()->getQuery());
        // pop the prepare event
        $profiler->pop();
        $this->assertEquals('INSERT INTO c_t_i_test_parent3 (added, id) VALUES (?, ?)', $profiler->pop()->getQuery());
        // pop the prepare event
        $profiler->pop();
        $this->assertEquals('INSERT INTO c_t_i_test_parent2 (name, verified) VALUES (?, ?)', $profiler->pop()->getQuery());
        $this->conn->addListener(new Doctrine_EventListener());
    }

    private function insertRecord(): void
    {
        $record           = new CTITest();
        $record->age      = 13;
        $record->name     = 'Jack Daniels';
        $record->verified = true;
        $record->added    = time();
        $record->save();
        $this->conn->clear();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParentalJoinsAreAddedAutomaticallyWithDql(): void
    {
        $this->insertRecord();
        $q = new Doctrine_Query();
        $q->from('CTITest c')->where('c.id = 1');

        $this->assertEquals('SELECT c.id AS c__id, c3.added AS c__added, c2.name AS c__name, c2.verified AS c__verified, c.age AS c__age FROM c_t_i_test_parent4 c LEFT JOIN c_t_i_test_parent2 c2 ON c.id = c2.id LEFT JOIN c_t_i_test_parent3 c3 ON c.id = c3.id WHERE (c.id = 1)', $q->getSqlQuery());

        $record = $q->fetchOne();
        self::assertInstanceOf(CTITest::class, $record);

        $this->assertEquals(1, $record->id);
        $this->assertEquals('Jack Daniels', $record->name);
        $this->assertTrue($record->verified);
        $this->assertTrue(isset($record->added));
        $this->assertEquals(13, $record->age);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testReferenfingParentColumnsUsesProperAliases(): void
    {
        $q = new Doctrine_Query();
        $this->insertRecord();
        $jack       = new CTITest();
        $jack->name = 'Jack';
        $jack->age  = 30;
        $jack->save();
        $this->conn->clear();

        $q->from('CTITest c')->where("c.name = 'Jack'");

        $this->assertEquals("SELECT c.id AS c__id, c3.added AS c__added, c2.name AS c__name, c2.verified AS c__verified, c.age AS c__age FROM c_t_i_test_parent4 c LEFT JOIN c_t_i_test_parent2 c2 ON c.id = c2.id LEFT JOIN c_t_i_test_parent3 c3 ON c.id = c3.id WHERE (c2.name = 'Jack')", $q->getSqlQuery());
        $this->assertSame(array(30), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'age'));

        $q = new Doctrine_Query();
        $q->from('CTITest c')->where("name = 'Jack'");

        $this->assertEquals("SELECT c.id AS c__id, c3.added AS c__added, c2.name AS c__name, c2.verified AS c__verified, c.age AS c__age FROM c_t_i_test_parent4 c LEFT JOIN c_t_i_test_parent2 c2 ON c.id = c2.id LEFT JOIN c_t_i_test_parent3 c3 ON c.id = c3.id WHERE (c2.name = 'Jack')", $q->getSqlQuery());
        $this->assertSame(array(30), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'age'));
    }

    private function groupedRecords(): Doctrine_Query
    {
        foreach (array(array('Ben', 2), array('Cara', 1), array('Ada', 2), array('Ada', 2)) as [$name, $added]) {
            $record        = new CTITest();
            $record->name  = $name;
            $record->added = $added;
            $record->save();
        }
        $this->conn->clear();

        return $this->query->select('c.name, c.added, COUNT(c.id) AS total')->from('CTITest c')
            ->groupBy('name, added')->orderBy('added ASC, name DESC');
    }

    public function testGroupingAndOrderingUseTheTablesThatOwnInheritedFields(): void
    {
        $query = $this->groupedRecords();
        self::assertStringEndsWith(
            ' GROUP BY c2.name, c3.added ORDER BY c3.added ASC, c2.name DESC',
            $query->getSqlQuery()
        );
        $rows = $query->fetchArray();
        self::assertIsArray($rows);
        self::assertSame(array('Cara', 'Ben', 'Ada'), array_column($rows, 'name'));
        self::assertSame(array(1, 1, 2), array_column($rows, 'total'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testGroupedInheritedFieldsWithScalarHydration(): void
    {
        // Graph hydration adds an ungrouped id, which ONLY_FULL_GROUP_BY rejects.
        $rows = $this->groupedRecords()->execute(array(), Doctrine_Core::HYDRATE_SCALAR);
        self::assertIsArray($rows);
        $this->assertSame(array('Cara', 'Ben', 'Ada'), array_column($rows, 'c_name'));
        $this->assertSame(array(1, 2, 2), array_column($rows, 'c_added'));
        $this->assertSame(array(1, 1, 2), array_column($rows, 'c_total'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testFetchingCtiRecordsSupportsLimitSubqueryAlgorithm(): void
    {
        $this->insertRecord();
        $record         = new CTITestOneToManyRelated;
        $record->name   = 'Someone';
        $record->cti_id = 1;
        $record->save();

        $this->conn->clear();

        $q = new Doctrine_Query();
        $q->from('CTITestOneToManyRelated c')->leftJoin('c.CTITest c2')->where('c.id = 1')->limit(1);

        $record = $q->fetchOne();
        self::assertInstanceOf(CTITestOneToManyRelated::class, $record);

        $this->assertEquals('Someone', $record->name);
        $this->assertEquals(1, $record->cti_id);

        $cti = $record->CTITest[0];
        self::assertInstanceOf(CTITest::class, $cti);

        $this->assertEquals(1, $cti->id);
        $this->assertEquals('Jack Daniels', $cti->name);
        $this->assertTrue($cti->verified);
        $this->assertTrue(isset($cti->added));
        $this->assertEquals(13, $cti->age);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdatingCtiRecordsUpdatesAllParentTables(): void
    {
        $this->insertRecord();
        $this->conn->clear();

        $profiler = new Doctrine_Connection_Profiler();
        $this->conn->addListener($profiler);

        $record = $this->conn->getTable('CTITest')->find(1);
        self::assertInstanceOf(CTITest::class, $record);

        $record->age      = 11;
        $record->name     = 'Jack';
        $record->verified = false;
        $record->added    = 0;

        $record->save();

        // pop the commit event
        $profiler->pop();
        $this->assertEquals('UPDATE c_t_i_test_parent4 SET age = ? WHERE id = ?', $profiler->pop()->getQuery());
        // pop the prepare event
        $profiler->pop();
        $this->assertEquals('UPDATE c_t_i_test_parent3 SET added = ? WHERE id = ?', $profiler->pop()->getQuery());
        // pop the prepare event
        $profiler->pop();
        $this->assertEquals('UPDATE c_t_i_test_parent2 SET name = ?, verified = ? WHERE id = ?', $profiler->pop()->getQuery());
        $this->conn->addListener(new Doctrine_EventListener());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateOperationIsPersistent(): void
    {
        $this->insertRecord();
        $record = $this->conn->getTable('CTITest')->find(1);
        self::assertInstanceOf(CTITest::class, $record);
        $record->age      = 11;
        $record->name     = 'Jack';
        $record->verified = false;
        $record->added    = 0;
        $record->save();
        $this->conn->clear();

        $record = $this->conn->getTable('CTITest')->find(1);
        self::assertInstanceOf(CTITest::class, $record);

        $this->assertEquals(1, $record->id);
        $this->assertEquals('Jack', $record->name);
        $this->assertFalse($record->verified);
        $this->assertEquals(0, $record->added);
        $this->assertEquals(11, $record->age);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testValidationSkipsOwnerOption(): void
    {
        $this->insertRecord();
        $this->conn->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        $record = $this->conn->getTable('CTITest')->find(1);
        self::assertInstanceOf(CTITest::class, $record);
        $record->name = 'winston';
        $this->assertTrue($record->isValid());
        $this->conn->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testDeleteIssuesQueriesOnAllJoinedTables(): void
    {
        $this->insertRecord();
        $this->conn->clear();

        $profiler = new Doctrine_Connection_Profiler();
        $this->conn->addListener($profiler);

        $record = $this->conn->getTable('CTITest')->find(1);
        self::assertInstanceOf(CTITest::class, $record);

        $record->delete();

        // pop the commit event

        // pop the prepare event
        $profiler->pop();
        $this->assertEquals('DELETE FROM c_t_i_test_parent2 WHERE id = ?', $profiler->pop()->getQuery());
        $profiler->pop();
        $this->assertEquals('DELETE FROM c_t_i_test_parent3 WHERE id = ?', $profiler->pop()->getQuery());
        $profiler->pop();
        $this->assertEquals('DELETE FROM c_t_i_test_parent4 WHERE id = ?', $profiler->pop()->getQuery());
        $this->conn->clear();
        foreach (array('CTITestParent2', 'CTITestParent3', 'CTITestParent4') as $model) {
            $this->assertCount(0, $this->conn->getTable($model), $model);
        }
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNoIdCti(): void
    {
        $NoIdTestChild               = new NoIdTestChild();
        $NoIdTestChild->name         = 'test';
        $NoIdTestChild->child_column = 'child';
        $NoIdTestChild->save();
        $this->conn->clear();

        $NoIdTestChild = Doctrine_Core::getTable('NoIdTestChild')->find(1);
        self::assertInstanceOf(NoIdTestChild::class, $NoIdTestChild);
        $this->assertEquals(1, $NoIdTestChild->myid);
        $this->assertEquals('test', $NoIdTestChild->name);
        $this->assertSame('child', $NoIdTestChild->child_column);
    }
}
/**
 * @property int|string|null $id
 */
abstract class CTIAbstractBase extends Doctrine_Record
{
}
/**
 * @property string|null $name
 */
class CTITestParent1 extends CTIAbstractBase
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 200);
    }
}
/**
 * @property bool|null $verified
 */
class CTITestParent2 extends CTITestParent1
{
    public function setTableDefinition()
    {
        parent::setTableDefinition();

        $this->hasColumn('verified', 'boolean', 1);
    }
}
/**
 * @property int|string|null $added
 */
class CTITestParent3 extends CTITestParent2
{
    public function setTableDefinition()
    {
        $this->hasColumn('added', 'integer');
    }
}
/**
 * @property int|string|null $age
 */
class CTITestParent4 extends CTITestParent3
{
    public function setTableDefinition()
    {
        $this->hasColumn('age', 'integer', 4);
    }
}
class CTITest extends CTITestParent4
{
}

/**
 * @property int|string|null $cti_id
 * @property string|null $name
 * @property Doctrine_Collection $CTITest
 */
class CTITestOneToManyRelated extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string');
        $this->hasColumn('cti_id', 'integer');
    }

    public function setUp()
    {
        $this->hasMany('CTITest', array('local' => 'cti_id', 'foreign' => 'id'));
    }
}

/**
 * @property string|null $name
 * @property int|string|null $myid
 */
class NoIdTestParent extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('myid', 'integer', null, array('autoincrement' => true, 'primary' => true));
        $this->hasColumn('name', 'string');
    }
}

/**
 * @property string|null $child_column
 */
class NoIdTestChild extends NoIdTestParent
{
    public function setTableDefinition()
    {
        $this->hasColumn('child_column', 'string');
    }
}
