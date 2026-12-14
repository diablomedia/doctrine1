<?php
/*
 *  $Id: RawSqlTestCase.php 1181 2007-03-20 23:22:51Z gnat $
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
 * Doctrine_RawSqlTestCase
 * This class tests the functinality of Doctrine_RawSql component
 *
 * @package     Doctrine
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision: 1181 $
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 */
#[\PHPUnit\Framework\Attributes\Group('unsorted')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_RawSqlTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testQueryParser(): void
    {
        $sql   = 'SELECT {p.*} FROM photos p';
        $query = new Doctrine_RawSql($this->connection);
        $query->parseDqlQuery($sql);

        $this->assertEquals(array('photos p'), $query->getSqlQueryPart('from'));


        $sql = 'SELECT {p.*} FROM (SELECT p.* FROM photos p LEFT JOIN photos_tags t ON t.photo_id = p.id WHERE t.tag_id = 65) p LEFT JOIN photos_tags t ON t.photo_id = p.id WHERE p.can_see = -1 AND t.tag_id = 62 LIMIT 200';
        $query->parseDqlQuery($sql);

        $this->assertEquals(array('(SELECT p.* FROM photos p LEFT JOIN photos_tags t ON t.photo_id = p.id WHERE t.tag_id = 65) p LEFT JOIN photos_tags t ON t.photo_id = p.id'), $query->getSqlQueryPart('from'));
        $this->assertEquals(array('p.can_see = -1 AND t.tag_id = 62'), $query->getSqlQueryPart('where'));
        $this->assertEquals(array(200), $query->getSqlQueryPart('limit'));
    }

    public function testAsteriskOperator(): void
    {
        // Selecting with *

        $query = new Doctrine_RawSql($this->connection);
        $query->parseDqlQuery('SELECT {entity.*} FROM entity');
        $fields = $query->getFields();

        $this->assertEquals(array('entity.*'), $fields);

        $query->addComponent('entity', 'Entity');

        $coll = $query->execute();

        $this->assertCount(11, $coll);
    }

    public function testLazyPropertyLoading(): void
    {
        $query = new Doctrine_RawSql($this->connection);
        $this->connection->clear();

        // selecting proxy objects (lazy property loading)

        $query->parseDqlQuery('SELECT {entity.name}, {entity.id} FROM entity');
        $fields = $query->getFields();

        $this->assertEquals(array('entity.name', 'entity.id'), $fields);
        $query->addComponent('entity', 'Entity');

        $coll = $query->execute();

        $this->assertCount(11, $coll);

        $this->assertEquals(Doctrine_Record::STATE_PROXY, $coll[0]->state());
        $this->assertEquals(Doctrine_Record::STATE_PROXY, $coll[3]->state());
    }
    public function testSmartMapping(): void
    {
        $query = new Doctrine_RawSql($this->connection);
        // smart component mapping (no need for additional addComponent call

        $query->parseDqlQuery('SELECT {entity.name}, {entity.id} FROM entity');
        $fields = $query->getFields();

        $this->assertEquals(array('entity.name', 'entity.id'), $fields);

        $coll = $query->execute();

        $this->assertCount(11, $coll);

        $this->assertEquals(Doctrine_Record::STATE_PROXY, $coll[0]->state());
        $this->assertEquals(Doctrine_Record::STATE_PROXY, $coll[3]->state());
    }

    public function testMultipleComponents(): void
    {
        $query = new Doctrine_RawSql($this->connection);
        // multi component fetching

        $query->parseDqlQuery('SELECT {entity.name}, {entity.id}, {phonenumber.*} FROM entity LEFT JOIN phonenumber ON phonenumber.entity_id = entity.id ORDER BY entity.id, phonenumber.id');

        $query->addComponent('entity', 'Entity');

        $query->addComponent('phonenumber', 'Entity.Phonenumber');

        $coll = $query->execute();
        $this->assertCount(11, $coll);

        $count = $this->conn->count();

        $this->assertCount(3, $coll[4]->Phonenumber);
        $this->assertSame('123 123', $coll[4]->Phonenumber[0]->phonenumber);
        $this->assertEquals($count, $this->conn->count());

        $this->assertCount(1, $coll[5]->Phonenumber);
        $this->assertSame('123 123', $coll[5]->Phonenumber[0]->phonenumber);
        $this->assertEquals($count, $this->conn->count());
    }

    public function testAliasesAreSupportedInAddComponent(): void
    {
        $query = new Doctrine_RawSql();
        $query->parseDqlQuery('SELECT {entity.name}, {entity.id}, {phonenumber.*} FROM entity LEFT JOIN phonenumber ON phonenumber.entity_id = entity.id ORDER BY entity.id, phonenumber.id');

        $query->addComponent('entity', 'Entity e');
        $query->addComponent('phonenumber', 'e.Phonenumber');

        $this->assertEquals(array('e', 'e.Phonenumber'), array_keys($query->getQueryComponents()));

        $coll = $query->execute();
        $this->assertCount(11, $coll);

        $count = $this->conn->count();

        $this->assertCount(3, $coll[4]['Phonenumber']);
        $this->assertSame('123 123', $coll[4]['Phonenumber'][0]['phonenumber']);
        $this->assertEquals($count, $this->conn->count());

        $this->assertCount(1, $coll[5]['Phonenumber']);
        $this->assertSame('123 123', $coll[5]['Phonenumber'][0]['phonenumber']);
        $this->assertEquals($count, $this->conn->count());
    }
    public function testPrimaryKeySelectForcing(): void
    {
        // forcing the select of primary key fields

        $query = new Doctrine_RawSql($this->connection);

        $query->parseDqlQuery('SELECT {entity.name} FROM entity');

        $coll = $query->execute();

        $this->assertCount(11, $coll);
        $this->assertTrue(is_numeric($coll[0]->id));
        $this->assertTrue(is_numeric($coll[3]->id));
        $this->assertTrue(is_numeric($coll[7]->id));
    }

    public function testConvenienceMethods(): void
    {
        $query = new Doctrine_RawSql($this->connection);
        $query->select('{entity.name}')->from('entity');
        $query->addComponent('entity', 'User');

        $coll = $query->execute();

        $this->assertCount(8, $coll);
        $this->assertTrue(is_numeric($coll[0]->id));
        $this->assertTrue(is_numeric($coll[3]->id));
        $this->assertTrue(is_numeric($coll[7]->id));
    }

    public function testColumnAggregationInheritance(): void
    {
        // forcing the select of primary key fields

        $query = new Doctrine_RawSql($this->connection);

        $query->parseDqlQuery('SELECT {entity.name} FROM entity');
        $query->addComponent('entity', 'User');
        $coll = $query->execute();

        $this->assertCount(8, $coll);
        $this->assertTrue(is_numeric($coll[0]->id));
        $this->assertTrue(is_numeric($coll[3]->id));
        $this->assertTrue(is_numeric($coll[7]->id));
    }

    public function testColumnAggregationInheritanceWithOrderBy(): void
    {
        // forcing the select of primary key fields

        $query = new Doctrine_RawSql($this->connection);

        $query->parseDqlQuery('SELECT {entity.name} FROM entity ORDER BY entity.name');
        $query->addComponent('entity', 'User');

        $this->assertEquals('SELECT entity.name AS entity__name, entity.id AS entity__id FROM entity WHERE entity.type = 0 ORDER BY entity.name', $query->getSqlQuery());


        $coll = $query->execute();

        $this->assertCount(8, $coll);
        $this->assertTrue(is_numeric($coll[0]->id));
        $this->assertTrue(is_numeric($coll[3]->id));
        $this->assertTrue(is_numeric($coll[7]->id));
    }

    public function testQueryParser2(): void
    {
        $query = new Doctrine_RawSql();

        $query->parseDqlQuery("SELECT {entity.name} FROM (SELECT entity.name FROM entity WHERE entity.name = 'something') WHERE entity.id = 2 ORDER BY entity.name");

        $this->assertEquals(
            "SELECT entity.name AS entity__name, entity.id AS entity__id FROM (SELECT entity.name FROM entity WHERE entity.name = 'something') WHERE entity.id = 2 ORDER BY entity.name",
            $query->getSqlQuery()
        );
    }

    public function testSelectingWithoutIdentifiersOnRootComponent(): void
    {
        $query = new Doctrine_RawSql();

        $query->parseDqlQuery('SELECT {entity.name}, {phonenumber.*} FROM entity LEFT JOIN phonenumber ON phonenumber.entity_id = entity.id ORDER BY entity.id, phonenumber.id LIMIT 3');
        $query->addComponent('entity', 'Entity');
        $query->addComponent('phonenumber', 'Entity.Phonenumber');
        $this->assertEquals('SELECT entity.name AS entity__name, entity.id AS entity__id, phonenumber.id AS phonenumber__id, phonenumber.phonenumber AS phonenumber__phonenumber, phonenumber.entity_id AS phonenumber__entity_id FROM entity LEFT JOIN phonenumber ON phonenumber.entity_id = entity.id ORDER BY entity.id, phonenumber.id LIMIT 3', $query->getSqlQuery());
        $coll = $query->execute(array(), Doctrine_Core::HYDRATE_ARRAY);
        self::assertIsArray($coll);

        $this->assertSame(array(1, 2, 3), array_column($coll, 'id'));
        $this->assertSame('123 123', $coll[2]['Phonenumber'][0]['phonenumber']);
    }

    public function testSwitchingTheFieldOrder(): void
    {
        $query = new Doctrine_RawSql();

        $query->parseDqlQuery('SELECT {phonenumber.*}, {entity.name} FROM entity LEFT JOIN phonenumber ON phonenumber.entity_id = entity.id ORDER BY entity.id, phonenumber.id LIMIT 3');
        $query->addComponent('entity', 'Entity');
        $query->addComponent('phonenumber', 'Entity.Phonenumber');
        $this->assertEquals('SELECT entity.name AS entity__name, entity.id AS entity__id, phonenumber.id AS phonenumber__id, phonenumber.phonenumber AS phonenumber__phonenumber, phonenumber.entity_id AS phonenumber__entity_id FROM entity LEFT JOIN phonenumber ON phonenumber.entity_id = entity.id ORDER BY entity.id, phonenumber.id LIMIT 3', $query->getSqlQuery());
        $coll = $query->execute(array(), Doctrine_Core::HYDRATE_ARRAY);
        self::assertIsArray($coll);

        $this->assertSame(array(1, 2, 3), array_column($coll, 'id'));
        $this->assertSame('123 123', $coll[2]['Phonenumber'][0]['phonenumber']);
    }

    public function testParseQueryPartShouldAddPartIfNotSelectAndAppend(): void
    {
        $query = new Doctrine_RawSql();
        $query->parseDqlQueryPart('test', 'test', true);
        $parts = $query->getSqlParts();
        $this->assertTrue(isset($parts['test']));
        $this->assertTrue(is_array($parts['test']));
        $this->assertTrue(isset($parts['test'][0]));
        $this->assertEquals('test', $parts['test'][0]);
    }

    public function testParseQueryShouldExtractGroupBy(): void
    {
        $query = new Doctrine_RawSql();
        $query->parseDqlQuery('having group');
        $parts = $query->getSqlParts();
        $this->assertEquals('group', $parts['having'][0]);
    }

    public function testThrowExceptionIfFieldNameIsOnWrongForm(): void
    {
        $query = new Doctrine_RawSql();
        $query->parseDqlQueryPart('select', '{test}');
        try {
            $query->getSqlQuery();
            $this->fail('Should throw exception');
        } catch (Doctrine_RawSql_Exception $exception) {
            $this->assertEquals('All selected fields in Sql query must be in format tableAlias.fieldName', $exception->getMessage());
        }
    }

    public function testThrowExceptionIfAliasDoesNotExist(): void
    {
        $query = new Doctrine_RawSql();
        $query->parseDqlQueryPart('select', '{test.test}');
        try {
            $query->getSqlQuery();
            $this->fail('Should throw exception');
        } catch (Doctrine_RawSql_Exception $exception) {
            $this->assertEquals("The associated component for table alias test couldn't be found.", $exception->getMessage());
        }
    }
}
