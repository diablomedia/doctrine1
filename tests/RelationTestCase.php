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
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_RelationTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = [...self::USER_TABLES, 'Account', 'RelationTestChild'];

        parent::prepareTables();
    }

    public function prepareData(): void
    {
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
        $this->conn->clear();
    }

    public function testInitData(): void
    {
        $users = $this->conn->query('FROM User');
        $this->assertCount(1, $users);
        $this->assertSame('someone@some.where', $users[0]->Email->address);
        $this->assertCount(3, $users[0]->Group);
        $this->assertCount(3, $users[0]->Phonenumber);
    }

    public function testUnlinkSupportsManyToManyRelations(): void
    {
        $users = Doctrine_Query::create()->from('User u')->where('u.name = ?', ['zYne'])->execute();

        $user = $users[0];

        $this->assertEquals(3, $user->Group->count());

        $user->unlink('Group', $user->Group->getPrimaryKeys(), true);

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

        $users = Doctrine_Query::create()->from('User u')->where('u.name = ?', ['zYne'])->execute();

        $user = $users[0];

        $this->assertEquals(3, $user->Phonenumber->count());

        $user->unlink('Phonenumber', $user->Phonenumber->getPrimaryKeys(), true);

        $this->assertEquals(0, $user->Phonenumber->count());

        $this->conn->clear();

        $phonenumber = Doctrine_Query::create()->from('Phonenumber p')->execute();

        $this->assertEquals(3, $phonenumber->count());
        $this->assertEquals(null, $phonenumber[0]->entity_id);
        $this->assertEquals(null, $phonenumber[1]->entity_id);
        $this->assertEquals(null, $phonenumber[2]->entity_id);
    }

    public function testDeferredUnlinkPreservesOtherMembershipsOnBothSides(): void
    {
        $user  = $this->objTable->findOneByName('zYne');
        $ids   = $user->Group->getPrimaryKeys();
        $other = $this->objTable->create(['name' => 'Ada']);
        self::assertInstanceOf(User::class, $other);
        $other->save();
        $other->link('Group', $ids[1], true);

        $user->unlink('Group', $ids[1]);
        $this->assertSame([$ids[0], $ids[2]], $user->Group->getPrimaryKeys());
        $this->assertSame(4, $this->conn->fetchOne('SELECT COUNT(*) FROM groupuser'));
        $user->save();
        $this->conn->clear();

        $reloaded = $this->objTable->find($user->id);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertEqualsCanonicalizing([$ids[0], $ids[2]], $reloaded->Group->getPrimaryKeys());
        $reloaded = $this->objTable->find($other->id);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertSame([$ids[1]], $reloaded->Group->getPrimaryKeys());
    }

    public function testRelinkingBeforeSaveCancelsPendingUnlink(): void
    {
        $user = $this->objTable->findOneByName('zYne');
        $ids  = $user->Group->getPrimaryKeys();
        $user->unlink('Group', $ids[1]);
        $user->link('Group', $ids[1]);
        $user->save();
        $this->conn->clear();

        $this->assertEqualsCanonicalizing($ids, $this->conn->fetchColumn('SELECT group_id FROM groupuser WHERE user_id = ?', [$user->id]));
    }

    public function testImmediateLinkMovesOnlySelectedPhoneNumbers(): void
    {
        $user  = $this->objTable->findOneByName('zYne');
        $ids   = $user->Phonenumber->getPrimaryKeys();
        $other = $this->objTable->create(['name' => 'Ada']);
        self::assertInstanceOf(User::class, $other);
        $other->save();
        $other->link('Phonenumber', [$ids[0], $ids[2]], true);
        $this->conn->clear();

        $reloaded = $this->objTable->find($user->id);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertSame([$ids[1]], $reloaded->Phonenumber->getPrimaryKeys());
        $reloaded = $this->objTable->find($other->id);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertEqualsCanonicalizing([$ids[0], $ids[2]], $reloaded->Phonenumber->getPrimaryKeys());
    }

    public function testOneToManyTreeRelationWithConcreteInheritance(): void
    {
        $component = new RelationTestChild();

        $rel = $component->getTable()->getRelation('Children');
        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $rel);

        $this->assertInstanceOf(Doctrine_Collection::class, $component->Children);
        $this->assertInstanceOf(RelationTestChild::class, $component->Children[0]);
        $component->name              = 'parent';
        $component->Children[0]->name = 'child';
        $component->save();
        $this->conn->clear();

        $parent = $component->getTable()->find($component->id);
        self::assertInstanceOf(RelationTestChild::class, $parent);
        $this->assertCount(1, $parent->Children);
        $this->assertSame('child', $parent->Children[0]->name);
    }

    public function testOneToOneTreeRelationWithConcreteInheritance(): void
    {
        $component = new RelationTestChild();

        $rel = $component->getTable()->getRelation('Parent');
        $this->assertInstanceOf(Doctrine_Relation_LocalKey::class, $rel);
        $component->name         = 'child';
        $component->Parent->name = 'parent';
        $component->save();
        $this->conn->clear();

        $child = $component->getTable()->find($component->id);
        self::assertInstanceOf(RelationTestChild::class, $child);
        $this->assertSame('parent', $child->Parent->name);
    }

    public function testManyToManyRelation(): void
    {
        $user = $this->objTable->findOneByName('zYne');

        // Load the join records before initializing the association.
        $groupIds = array_column($user->Groupuser->toArray(false), 'group_id');
        $this->assertCount(3, $groupIds);
        $this->assertEqualsCanonicalizing($groupIds, $user->Group->getPrimaryKeys());
        $this->assertInstanceOf(Doctrine_Relation_Association::class, $user->getTable()->getRelation('Group'));
    }

    public function testOneToOneLocalKeyRelation(): void
    {
        $user = $this->objTable->findOneByName('zYne');

        $this->assertInstanceOf(Doctrine_Relation_LocalKey::class, $user->getTable()->getRelation('Email'));
        $this->assertSame($user->email_id, $user->Email->id);
        $this->assertSame('someone@some.where', $user->Email->address);
    }

    public function testOneToOneForeignKeyRelation(): void
    {
        $user = $this->objTable->findOneByName('zYne');

        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $user->getTable()->getRelation('Account'));
        $user->Account->amount = 25;
        $user->save();
        $this->conn->clear();
        $reloaded = $this->objTable->find($user->id);
        self::assertInstanceOf(User::class, $reloaded);
        $account = $reloaded->Account;
        $this->assertSame($user->id, $account->entity_id);
        $this->assertSame(25, $account->amount);
    }

    public function testRelationUsesGeneratedNameWhenForeignKeyNameIsMissing(): void
    {
        $relation = $this->conn->getTable('User')->getRelation('Phonenumber');
        self::assertNull($relation['foreignKeyName']);
        self::assertSame($this->conn->generateUniqueRelationForeignKeyName($relation), $relation->getForeignKeyName());
    }

    public function testOneToManyForeignKeyRelation(): void
    {
        $user = $this->objTable->findOneByName('zYne');

        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $user->getTable()->getRelation('Phonenumber'));
        $this->assertEqualsCanonicalizing(
            ['123 123', '234 234', '456 456'],
            array_column($user->Phonenumber->toArray(false), 'phonenumber'),
        );
    }
}
