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
 * Doctrine_Relation_NestTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('relation')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Relation_NestTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('NestTest', 'NestReference', 'Email', 'Entity', 'EntityReference');

        parent::prepareTables();
    }

    private function insertTree(): void
    {
        $nest                                              = new NestTest();
        $nest->name                                        = 'n 1';
        $nest->Parents[0]->name                            = 'p 1';
        $nest->Parents[1]->name                            = 'p 2';
        $nest->Parents[2]->name                            = 'p 3';
        $nest->Children[0]->name                           = 'c 1';
        $nest->Children[0]->Children[0]->name              = 'c c 1';
        $nest->Children[0]->Children[1]->name              = 'c c 2';
        $nest->Children[1]->name                           = 'c 2';
        $nest->Children[1]->Parents->offsetGet(null)->name = 'n 2';
        $nest->save();

        $this->connection->clear();
    }

    public function testInitJoinTableSelfReferencingInsertingData(): void
    {
        $e       = new Entity();
        $e->name = 'Entity test';

        $this->assertInstanceOf(Entity::class, $e->Entity[0]);
        $this->assertInstanceOf(Entity::class, $e->Entity[1]);

        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $e->Entity[0]->state());
        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $e->Entity[1]->state());

        $e->Entity[0]->name = 'Friend 1';
        $e->Entity[1]->name = 'Friend 2';

        $e->Entity[0]->Entity[0]->name = 'Friend 1 1';
        $e->Entity[0]->Entity[1]->name = 'Friend 1 2';

        $e->Entity[1]->Entity[0]->name = 'Friend 2 1';
        $e->Entity[1]->Entity[1]->name = 'Friend 2 2';

        $this->assertEquals('Friend 1', $e->Entity[0]->name);
        $this->assertEquals('Friend 2', $e->Entity[1]->name);

        $this->assertEquals('Friend 1 1', $e->Entity[0]->Entity[0]->name);
        $this->assertEquals('Friend 1 2', $e->Entity[0]->Entity[1]->name);

        $this->assertEquals('Friend 2 1', $e->Entity[1]->Entity[0]->name);
        $this->assertEquals('Friend 2 2', $e->Entity[1]->Entity[1]->name);

        $this->assertEquals(Doctrine_Record::STATE_TDIRTY, $e->Entity[0]->state());
        $this->assertEquals(Doctrine_Record::STATE_TDIRTY, $e->Entity[1]->state());

        $count = count($this->conn);

        $e->save();

        $this->assertEquals(($count + 13), $this->conn->count());
    }

    public function testNestRelationsFetchingData(): void
    {
        $e                  = new Entity();
        $e->name            = 'Entity test';
        $e->Entity[0]->name = 'Friend 1';
        $e->Entity[1]->name = 'Friend 2';

        $e->Entity[0]->Entity[0]->name = 'Friend 1 1';
        $e->Entity[0]->Entity[1]->name = 'Friend 1 2';

        $e->Entity[1]->Entity[0]->name = 'Friend 2 1';
        $e->Entity[1]->Entity[1]->name = 'Friend 2 2';
        $e->save();
        $this->connection->clear();

        $e = $this->conn->queryOne('FROM Entity e LEFT JOIN e.Entity e2 LEFT JOIN e2.Entity e3 WHERE (e.id = 1) ORDER BY e.name, e2.name, e3.name');
        self::assertInstanceOf(Entity::class, $e);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $e->state());

        $this->assertInstanceOf(Entity::class, $e->Entity[0]);
        $this->assertInstanceOf(Entity::class, $e->Entity[1]);

        $this->assertEquals('Friend 1', $e->Entity[0]->name);
        $this->assertEquals('Friend 2', $e->Entity[1]->name);

        $this->assertEquals('Entity test', $e->Entity[0]->Entity[0]->name);
        $this->assertEquals('Friend 1 1', $e->Entity[0]->Entity[1]->name);
        $this->assertEquals('Friend 1 2', $e->Entity[0]->Entity[2]->name);

        $this->assertSame($e, $e->Entity[1]->Entity[0]);
        $this->assertEquals('Friend 2 1', $e->Entity[1]->Entity[1]->name);
        $this->assertEquals('Friend 2 2', $e->Entity[1]->Entity[2]->name);

        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $e->Entity[0]->state());
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $e->Entity[1]->state());

        $this->assertTrue(is_numeric($e->id));

        $result = $this->conn->execute('SELECT * FROM entity_reference')->fetchAll(PDO::FETCH_ASSOC);

        $this->assertCount(6, $result);

        $this->connection->clear();

        $e = $e->getTable()->find($e->id);

        $count = count($this->conn);

        $this->assertInstanceOf(Entity::class, $e);

        $this->assertInstanceOf(Entity::class, $e->Entity[0]);
        $this->assertInstanceOf(Entity::class, $e->Entity[1]);

        $this->assertEquals(count($this->conn), ($count + 1));

        $this->assertEquals('Friend 1', $e->Entity[0]->name);
        $this->assertEquals('Friend 2', $e->Entity[1]->name);

        $this->assertEquals('Entity test', $e->Entity[0]->Entity[0]->name);
        $this->assertEquals('Friend 1 1', $e->Entity[0]->Entity[1]->name);

        $this->assertEquals(count($this->conn), ($count + 2));

        $this->assertEquals('Entity test', $e->Entity[1]->Entity[0]->name);
        $this->assertEquals('Friend 2 1', $e->Entity[1]->Entity[1]->name);

        $this->assertEquals(count($this->conn), ($count + 3));

        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $e->Entity[0]->state());
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $e->Entity[1]->state());

        $coll = $this->connection->query("FROM Entity WHERE Entity.name = 'Friend 1'");
        $this->assertCount(1, $coll);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $coll[0]->state());

        $this->assertEquals('Friend 1', $coll[0]->name);

        $query = new Doctrine_Query($this->connection);

        $query->from('Entity e LEFT JOIN e.Entity e2')->where("e2.name = 'Friend 1 1'");

        $coll = $query->execute();

        $this->assertCount(1, $coll);
    }

    public function testNestRelationsParsing(): void
    {
        $nest = new NestTest();

        $rel = $nest->getTable()->getRelation('Parents');

        $this->assertInstanceOf(Doctrine_Relation_Nest::class, $rel);

        $this->assertEquals('child_id', $rel->getLocal());
        $this->assertEquals('parent_id', $rel->getForeign());
    }

    public function testNestRelationsSaving(): void
    {
        $this->insertTree();
        $this->assertCount(9, $this->conn->query('FROM NestTest'));
        $this->assertSame(8, $this->conn->fetchOne('SELECT COUNT(*) FROM nest_reference'));
    }

    public function testNestRelationsLoading(): void
    {
        $this->insertTree();
        $nest = $this->conn->queryOne('FROM NestTest n WHERE n.id = 1');
        self::assertInstanceOf(NestTest::class, $nest);

        $this->assertEquals(3, $nest->Parents->count());
        $this->assertEquals(2, $nest->Children->count());
        $this->assertEquals(2, $nest->Children[0]->Children->count());
        $this->assertEquals(2, $nest->Children[1]->Parents->count());

        $this->connection->clear();
    }

    public function testEqualNestRelationsLoading(): void
    {
        $this->insertTree();
        $nest = $this->conn->queryOne('FROM NestTest n WHERE n.id = 1');
        self::assertInstanceOf(NestTest::class, $nest);

        $this->assertEquals(5, $nest->Relatives->count());
        $this->assertEqualsCanonicalizing(
            array('p 1', 'p 2', 'p 3', 'c 1', 'c 2'),
            array_column($nest->Relatives->toArray(false), 'name')
        );
    }

    public function testNestRelationsQuerying(): void
    {
        $this->insertTree();
        $this->connection->clear();

        $q = new Doctrine_Query();

        $q->from('NestTest n')->innerJoin('n.Parents p')->where('n.id = 1');

        $n = $q->execute();

        $this->assertEquals(3, $n[0]->Parents->count());
        $this->assertEqualsCanonicalizing(array('p 1', 'p 2', 'p 3'), array_column($n[0]->Parents->toArray(false), 'name'));
    }

    public function testNestRelationsQuerying2(): void
    {
        $this->insertTree();
        $this->connection->clear();

        $q = new Doctrine_Query();

        $q->from('NestTest n')->innerJoin('n.Children c')->where('n.id = 1');

        $n = $q->execute();

        $this->assertEquals(2, $n[0]->Children->count());
        $this->assertEqualsCanonicalizing(array('c 1', 'c 2'), array_column($n[0]->Children->toArray(false), 'name'));
    }

    public function testEqualNestRelationsQuerying(): void
    {
        $this->insertTree();
        $this->connection->clear();

        $q = new Doctrine_Query();

        $q->from('NestTest n')->innerJoin('n.Relatives r')->where('n.id = 1');

        $n = $q->execute();

        $this->assertEquals('SELECT n.id AS n__id, n.name AS n__name, n2.id AS n2__id, n2.name AS n2__name FROM nest_test n INNER JOIN nest_reference n3 ON (n.id = n3.child_id OR n.id = n3.parent_id) INNER JOIN nest_test n2 ON (n2.id = n3.parent_id OR n2.id = n3.child_id) AND n2.id != n.id WHERE (n.id = 1)', $q->getSqlQuery());

        $this->assertEquals(5, $n[0]->Relatives->count());
        $this->assertEqualsCanonicalizing(array('p 1', 'p 2', 'p 3', 'c 1', 'c 2'), array_column($n[0]->Relatives->toArray(false), 'name'));
    }
}
