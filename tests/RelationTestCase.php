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
 * Doctrine_RelationTestCase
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
class Doctrine_RelationTestCase extends Doctrine_UnitTestCase
{
    public function prepareData()
    {
    }
    public function prepareTables()
    {
        $this->tables = array('RelationTest', 'RelationTestChild', 'Group', 'Groupuser', 'User', 'Email', 'Account', 'Phonenumber');

        parent::prepareTables();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $user = new User();

        $user->name           = 'zYne';
        $user->Group[0]->name = 'Some Group';
        $user->Group[1]->name = 'Other Group';
        $user->Group[2]->name = 'Third Group';

        $user->Phonenumber[0]->phonenumber = '123 123';
        $user->Phonenumber[1]->phonenumber = '234 234';
        $user->Phonenumber[2]->phonenumber = '456 456';

        $user->Email->address = 'someone@some.where';

        $user->save();
    }

    public function testInitData(): void
    {
        $this->assertCount(1, $this->conn->query('FROM User'));
    }

    public function testUnlinkSupportsManyToManyRelations(): void
    {
        $users = Doctrine_Query::create()->from('User u')->where('u.name = ?', array('zYne'))->execute();

        $user = $users[0];

        $this->assertEquals(3, $user->Group->count());

        $user->unlink('Group', array(2, 3, 4), true);

        $this->assertEquals(0, $user->Group->count());

        $this->conn->clear();

        $groups = Doctrine_Query::create()->from('Group g')->execute();

        $this->assertCount(3, $groups);

        $links = Doctrine_Query::create()->from('GroupUser gu')->execute();

        $this->assertEquals(0, $links->count());
    }

    public function testUnlinkSupportsOneToManyRelations(): void
    {
        $this->conn->clear();

        $users = Doctrine_Query::create()->from('User u')->where('u.name = ?', array('zYne'))->execute();

        $user = $users[0];

        $this->assertEquals(3, $user->Phonenumber->count());

        $user->unlink('Phonenumber', array(1, 2, 3), true);

        $this->assertEquals(0, $user->Phonenumber->count());

        $this->conn->clear();

        $phonenumber = Doctrine_Query::create()->from('Phonenumber p')->execute();

        $this->assertEquals(3, $phonenumber->count());
        $this->assertEquals(null, $phonenumber[0]->entity_id);
        $this->assertEquals(null, $phonenumber[1]->entity_id);
        $this->assertEquals(null, $phonenumber[2]->entity_id);
    }

    public function testOneToManyTreeRelationWithConcreteInheritance(): void
    {
        $component = new RelationTestChild();

        $rel = $component->getTable()->getRelation('Children');
        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $rel);

        $this->assertInstanceOf(Doctrine_Collection::class, $component->Children);
        $this->assertInstanceOf(RelationTestChild::class, $component->Children[0]);
    }

    public function testOneToOneTreeRelationWithConcreteInheritance(): void
    {
        $component = new RelationTestChild();

        $rel = $component->getTable()->getRelation('Parent');
        $this->assertInstanceOf(Doctrine_Relation_LocalKey::class, $rel);
    }
    public function testManyToManyRelation(): void
    {
        $user = new User();

        // test that join table relations can be initialized even before the association have been initialized
        $user->Groupuser;
        //$this->assertTrue($user->getTable()->getRelation('Groupuser') instanceof Doctrine_Relation_ForeignKey);
        $this->assertInstanceOf(Doctrine_Relation_Association::class, $user->getTable()->getRelation('Group'));
    }
    public function testOneToOneLocalKeyRelation(): void
    {
        $user = new User();

        $this->assertInstanceOf(Doctrine_Relation_LocalKey::class, $user->getTable()->getRelation('Email'));
    }
    public function testOneToOneForeignKeyRelation(): void
    {
        $user = new User();

        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $user->getTable()->getRelation('Account'));
    }
    public function testOneToManyForeignKeyRelation(): void
    {
        $user = new User();

        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $user->getTable()->getRelation('Phonenumber'));
    }
}
