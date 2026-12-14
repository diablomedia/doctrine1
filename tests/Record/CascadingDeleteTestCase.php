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
 * Doctrine_CascadingDelete_TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('record')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Record_CascadingDeleteTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables   = array();
        $this->tables[] = 'ForeignKeyTest';
        $this->tables[] = 'CascadeDelete_HouseOwner';
        $this->tables[] = 'CascadeDelete_House';
        $this->tables[] = 'CascadeDelete_CompositeKeyItem';
        $this->tables[] = 'CascadeDelete_ManyManySideA';
        $this->tables[] = 'CascadeDelete_ManyManySideB';
        $this->tables[] = 'CascadeDelete_ManyManyAToB';
        parent::prepareTables();
    }
    public function testCascadingDeleteEmulation(): void
    {
        $r                    = new ForeignKeyTest;
        $r->name              = 'Parent';
        $r->Children[0]->name = 'Child 1';
        $this->assertEquals(null, $r->id);
        $this->assertEquals(null, $r->Children[0]->id);
        $r->save();

        $this->assertEquals(1, $r->id);
        $this->assertEquals(2, $r->Children[0]->id);

        $this->connection->clear();

        $r = $this->connection->query('FROM ForeignKeyTest f ORDER BY f.id');

        $this->assertEquals(2, $r->count());

        // Deleting the parent should also remove its child.
        $r[0]->delete();

        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $r[0]->state());
        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $r[0]->Children[0]->state());

        $this->connection->clear();

        $r = $this->connection->query('FROM ForeignKeyTest f ORDER BY f.id');

        $this->assertEquals(0, $r->count());
    }

    public function testCascadingDeleteEmulationWithListenerInvocations(): void
    {
        $cascadeListener = new CascadeDeleteListener($this);
        $this->conn->getTable('ForeignKeyTest')->addRecordListener($cascadeListener);

        $r                                 = new ForeignKeyTest;
        $r->name                           = 'Parent';
        $r->Children[0]->name              = 'Child 1';
        $r->Children[0]->Children[0]->name = 'Child 1 Child 1';
        $r->Children[1]->name              = 'Child 2';
        $r->save();

        $this->connection->clear();

        $r = $this->connection->query('FROM ForeignKeyTest f ORDER BY f.id');

        $this->assertEquals(4, $r->count());

        // should delete the children recursively
        $r[0]->delete();

        // validate listener invocations
        $this->assertTrue($cascadeListener->preDeleteInvoked);
        $this->assertEquals(4, $cascadeListener->preDeleteInvocationCount);
        $this->assertTrue($cascadeListener->postDeleteInvoked);
        $this->assertEquals(4, $cascadeListener->postDeleteInvocationCount);
        $cascadeListener->reset();

        $this->connection->clear();

        $r = $this->connection->query('FROM ForeignKeyTest f ORDER BY f.id');
        $this->assertEquals(0, $r->count());
    }

    public function testBidirectionalCascadeDeleteDoesNotCauseInfiniteLoop(): void
    {
        $house            = new CascadeDelete_House();
        $house->bathrooms = 4;
        $owner            = new CascadeDelete_HouseOwner();
        $owner->name      = 'Bill Clinton';
        $owner->house     = $house;
        $house->owner     = $owner;
        $owner->save();

        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $owner->state());
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $house->state());
        $this->assertTrue($owner->exists());
        $this->assertTrue($house->exists());

        $house->delete();

        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $owner->state());
        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $house->state());
        $this->assertFalse($owner->exists());
        $this->assertFalse($house->exists());
        $this->conn->clear();
        $this->assertCount(0, $this->conn->query('FROM CascadeDelete_HouseOwner'));
        $this->assertCount(0, $this->conn->query('FROM CascadeDelete_House'));
    }

    public function testCascadingDeleteInOneToZeroOrOneRelation(): void
    {
        $owner       = new CascadeDelete_HouseOwner();
        $owner->name = 'Jeff Bridges';
        $owner->save();
        $owner->delete();
        $this->assertFalse($owner->exists());
    }

    public function testDeletionOfCompositeKeys(): void
    {
        $compItem      = new CascadeDelete_CompositeKeyItem();
        $compItem->id1 = 10;
        $compItem->id2 = 11;
        $compItem->save();
        $compItem->delete();

        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $compItem->state());
        $this->assertFalse($compItem->exists());
    }

    public function testCascadeDeleteManyMany(): void
    {
        $a1       = new CascadeDelete_ManyManySideA();
        $a1->name = 'some';
        $b1       = new CascadeDelete_ManyManySideB();
        $b1->name = 'beta';
        $a1->Bs[] = $b1;
        //$b1->As[] = $a1; <- This causes 2 insertions into the AToB table => BUG

        $a1->save();
        $this->assertCount(1, $this->conn->query('FROM CascadeDelete_ManyManyAToB'));

        $a1->delete();

        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $a1->state());
        $this->assertFalse($a1->exists());
        $this->assertEquals(Doctrine_Record::STATE_TCLEAN, $b1->state());
        $this->assertFalse($b1->exists());

        $a1->refreshRelated('assocsA');
        $this->assertCount(0, $a1->assocsA);
        $b1->refreshRelated('assocsB');
        $this->assertCount(0, $b1->assocsB);
        $this->conn->clear();
        $this->assertCount(0, $this->conn->query('FROM CascadeDelete_ManyManyAToB'));
        $this->assertCount(0, $this->conn->query('FROM CascadeDelete_ManyManySideA'));
        $this->assertCount(0, $this->conn->query('FROM CascadeDelete_ManyManySideB'));
    }
}

/* This listener is used to verify the correct invocations of listeners during the
   delete procedure, as well as to verify the object states at the defined points. */
class CascadeDeleteListener extends Doctrine_Record_Listener
{
    /** @var Doctrine_Record_CascadingDeleteTestCase */
    private $_test;
    /** @var bool */
    public $preDeleteInvoked = false;
    /** @var int */
    public $preDeleteInvocationCount = 0;
    /** @var bool */
    public $postDeleteInvoked = false;
    /** @var int */
    public $postDeleteInvocationCount = 0;

    public function __construct(Doctrine_Record_CascadingDeleteTestCase $test)
    {
        $this->_test = $test;
    }

    public function preDelete(Doctrine_Event $event)
    {
        $this->_test->assertEquals(Doctrine_Record::STATE_CLEAN, $event->getInvoker()->state());
        $this->preDeleteInvoked = true;
        $this->preDeleteInvocationCount++;
    }

    public function postDelete(Doctrine_Event $event)
    {
        $this->_test->assertEquals(Doctrine_Record::STATE_TCLEAN, $event->getInvoker()->state());
        $this->postDeleteInvoked = true;
        $this->postDeleteInvocationCount++;
    }

    public function reset(): void
    {
        $this->preDeleteInvoked          = false;
        $this->preDeleteInvocationCount  = 0;
        $this->postDeleteInvoked         = false;
        $this->postDeleteInvocationCount = 0;
    }
}

/* The following is a typical one-to-one cascade => delete scenario. The association
   is bidirectional, as is the cascade. */

/**
 * @property CascadeDelete_House $house
 * @property string|null $name
 */
class CascadeDelete_HouseOwner extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array('primary' => true, 'autoincrement' => true));
        $this->hasColumn('name', 'string', 50);
    }
    public function setUp()
    {
        $this->hasOne('CascadeDelete_House as house', array(
                'local'   => 'id', 'foreign' => 'owner_id',
                'cascade' => array('delete')));
    }
}

/**
 * @property int|string|null $bathrooms
 * @property CascadeDelete_HouseOwner $owner
 */
class CascadeDelete_House extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array('primary' => true, 'autoincrement' => true));
        $this->hasColumn('bathrooms', 'integer', 1);
        $this->hasColumn('owner_id', 'integer', 4);
    }
    public function setUp()
    {
        $this->hasOne('CascadeDelete_HouseOwner as owner', array(
                'local'   => 'owner_id', 'foreign' => 'id',
                'cascade' => array('delete')));
    }
}


/* The following is just a stand-alone class with a composite-key to test the new
   deletion routines with composite keys. Composite foreign keys are currently not
   supported, so we can't test this class in a cascade => delete scenario. */

/**
 * @property int|string|null $id1
 * @property int|string|null $id2
 */
class CascadeDelete_CompositeKeyItem extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id1', 'integer', 4, array('primary' => true));
        $this->hasColumn('id2', 'integer', 4, array('primary' => true));
    }
}


/* The following is an app-level cascade => delete setup of a many-many association
   Note that such a scenario is very unlikely in the real world and also pretty
   slow. */

/**
 * @property Doctrine_Collection $Bs
 * @property Doctrine_Collection $assocsA
 * @property string|null $name
 */
class CascadeDelete_ManyManySideA extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array('primary' => true, 'autoincrement' => true));
        $this->hasColumn('name', 'string', 4);
    }
    public function setUp()
    {
        $this->hasMany('CascadeDelete_ManyManySideB as Bs', array(
                'local'    => 'a_id', 'foreign' => 'b_id',
                'refClass' => 'CascadeDelete_ManyManyAToB',
                'cascade'  => array('delete')));

        // overrides the doctrine-generated relation to the association class
        // in order to apply the app-level cascade
        $this->hasMany('CascadeDelete_ManyManyAToB as assocsA', array(
                'local'   => 'id', 'foreign' => 'a_id',
                'cascade' => array('delete')));
    }
}

/**
 * @property Doctrine_Collection $assocsB
 * @property string|null $name
 */
class CascadeDelete_ManyManySideB extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array('primary' => true, 'autoincrement' => true));
        $this->hasColumn('name', 'string', 4);
    }
    public function setUp()
    {
        $this->hasMany('CascadeDelete_ManyManySideA as As', array(
                'local'    => 'b_id', 'foreign' => 'a_id',
                'refClass' => 'CascadeDelete_ManyManyAToB',
                'cascade'  => array('delete')));

        // overrides the doctrine-generated relation to the association class
        // in order to apply the app-level cascade
        $this->hasMany('CascadeDelete_ManyManyAToB as assocsB', array(
                'local'   => 'id', 'foreign' => 'b_id',
                'cascade' => array('delete')));
    }
}

class CascadeDelete_ManyManyAToB extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('a_id', 'integer', 4, array('primary' => true));
        $this->hasColumn('b_id', 'integer', 4, array('primary' => true));
    }
}
