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
 * Doctrine_CollectionTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_CollectionTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array(...self::USER_TABLES, 'Resource', 'ResourceType', 'ResourceReference');
        parent::prepareTables();
    }

    public function testLoadRelatedForAssociation(): void
    {
        $coll = $this->connection->query('FROM User u ORDER BY u.id');

        $this->assertCount(8, $coll);

        $coll[0]->Group[1]->name = 'Actors House 2';

        $coll[0]->Group[2]->name = 'Actors House 3';

        $coll[2]->Group[0]->name = 'Actors House 4';
        $coll[2]->Group[1]->name = 'Actors House 5';
        $coll[2]->Group[2]->name = 'Actors House 6';

        $coll[5]->Group[0]->name = 'Actors House 7';
        $coll[5]->Group[1]->name = 'Actors House 8';
        $coll[5]->Group[2]->name = 'Actors House 9';

        $coll->save();

        $this->connection->clear();

        $coll = $this->connection->query('FROM User u ORDER BY u.id');

        $this->assertCount(8, $coll);
        $this->assertEquals(2, $coll[0]->Group->count());
        $this->assertEquals(1, $coll[1]->Group->count());
        $this->assertEquals(3, $coll[2]->Group->count());
        $this->assertEquals(3, $coll[5]->Group->count());

        $this->connection->clear();

        $coll = $this->connection->query('FROM User u ORDER BY u.id');

        $this->assertCount(8, $coll);

        $count = $this->connection->count();

        $coll->loadRelated('Group');
        $this->assertEquals(($count + 1), $this->connection->count());
        $this->assertEquals(2, $coll[0]->Group->count());
        $this->assertEquals(($count + 1), $this->connection->count());
        $this->assertEquals(1, $coll[1]->Group->count());

        $this->assertEquals(($count + 1), $this->connection->count());

        $this->assertEquals(3, $coll[2]->Group->count());

        $this->assertEquals(($count + 1), $this->connection->count());
        $this->assertEquals(3, $coll[5]->Group->count());

        $this->assertEquals(($count + 1), $this->connection->count());

        $this->connection->clear();
    }

    public function testOffsetGetWithNullArgumentReturnsNewRecord(): void
    {
        $coll = new Doctrine_Collection('User');
        $this->assertCount(0, $coll);

        $coll->offsetGet(null)->name = 'zYne';

        $this->assertCount(1, $coll);
        $this->assertEquals('zYne', $coll[0]->name);
    }

    private function saveResourcesWithTypes(): void
    {
        $resource                   = new Doctrine_Collection('Resource');
        $resource[0]->name          = 'resource 1';
        $resource[0]->Type[0]->type = 'type 1';
        $resource[0]->Type[1]->type = 'type 2';
        $resource[1]->name          = 'resource 2';
        $resource[1]->Type[0]->type = 'type 3';
        $resource[1]->Type[1]->type = 'type 4';

        $resource->save();
        $this->connection->clear();
    }

    public function testLoadRelatedForNormalAssociation(): void
    {
        $this->saveResourcesWithTypes();
        $resources = $this->connection->query('FROM Resource r ORDER BY r.id');

        $count = $this->connection->count();
        $resources->loadRelated('Type');

        $this->assertEquals(($count + 1), $this->connection->count());
        $this->assertSame('resource 1', $resources[0]->name);
        $this->assertSame('resource 2', $resources[1]->name);

        // Aliased associations can still lazy-load on first access after loadRelated().
        $this->assertEqualsCanonicalizing(array('type 1', 'type 2'), array_column($resources[0]->Type->getData(), 'type'));
        $this->assertEqualsCanonicalizing(array('type 3', 'type 4'), array_column($resources[1]->Type->getData(), 'type'));
    }

    public function testJoinedAssociationAliasLoadsBothCollectionsInOneQuery(): void
    {
        $this->saveResourcesWithTypes();
        $count     = $this->connection->count();
        $resources = $this->connection->query('FROM Resource r LEFT JOIN r.Type t ORDER BY r.id, t.id');

        $this->assertCount(2, $resources);
        $this->assertSame(array('type 1', 'type 2'), array_column($resources[0]->Type->getData(), 'type'));
        $this->assertSame(array('type 3', 'type 4'), array_column($resources[1]->Type->getData(), 'type'));
        $this->assertSame($count + 1, $this->connection->count());
    }

    public function testAdd(): void
    {
        $coll = new Doctrine_Collection($this->objTable);
        $coll->add(new User());
        $this->assertCount(1, $coll);
        $coll->add(new User());
        $this->assertCount(2, $coll);

        $this->assertEquals(array(0,1), $coll->getKeys());

        $coll[2] = new User();

        $this->assertCount(3, $coll);
        $this->assertEquals(array(0,1,2), $coll->getKeys());
    }

    public function testLoadRelated(): void
    {
        $coll = $this->connection->query('FROM User u');

        $q = $coll->loadRelated();

        $this->assertInstanceOf(Doctrine_Query::class, $q);

        $q->addFrom('User.Group g');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id, e2.id AS e2__id, e2.name AS e2__name, e2.loginname AS e2__loginname, e2.password AS e2__password, e2.type AS e2__type, e2.created AS e2__created, e2.updated AS e2__updated, e2.email_id AS e2__email_id FROM entity e LEFT JOIN groupuser g ON (e.id = g.user_id) LEFT JOIN entity e2 ON e2.id = g.group_id AND e2.type = 1 WHERE (e.id IN (?, ?, ?, ?, ?, ?, ?, ?) AND (e.type = 0))', $q->getSqlQuery($coll->getPrimaryKeys()));

        $coll2 = $q->execute($coll->getPrimaryKeys());
        $this->assertEquals($coll2->count(), $coll->count());

        $count = $this->connection->count();
        $coll[0]->Group[0];
        $this->assertEquals($count, $this->connection->count());
    }

    public function testLoadRelatedForLocalKeyRelation(): void
    {
        $coll = $this->connection->query('FROM User u ORDER BY u.id');

        $this->assertCount(8, $coll);

        $count = $this->connection->count();
        $coll->loadRelated('Email');

        $this->assertEquals(($count + 1), $this->connection->count());

        $this->assertEquals('zYne@example.com', $coll[0]->Email->address);

        $this->assertEquals(($count + 1), $this->connection->count());

        $this->assertEquals('caine@example.com', $coll[2]->Email->address);

        $this->assertEquals('kitano@example.com', $coll[3]->Email->address);

        $this->assertEquals('stallone@example.com', $coll[4]->Email->address);

        $this->assertEquals(($count + 1), $this->connection->count());

        $this->connection->clear();
    }

    public function testLoadRelatedForForeignKey(): void
    {
        $coll = $this->connection->query('FROM User u ORDER BY u.id');
        $this->assertCount(8, $coll);

        $count = $this->connection->count();
        $coll->loadRelated('Phonenumber');

        $this->assertEquals(($count + 1), $this->connection->count());

        $this->assertEquals('123 123', $coll[0]->Phonenumber[0]->phonenumber);

        $this->assertEquals(($count + 1), $this->connection->count());

        $coll[0]->Phonenumber[1]->phonenumber;

        $this->assertEquals(($count + 1), $this->connection->count());

        $this->assertEqualsCanonicalizing(
            array('111 555 333', '123 213', '444 555'),
            array_column($coll[4]->Phonenumber->getData(), 'phonenumber')
        );
        $this->assertEquals('111 222 333', $coll[5]->Phonenumber[0]->phonenumber);
        $this->assertEqualsCanonicalizing(
            array('111 222 333', '222 123', '123 456'),
            array_column($coll[6]['Phonenumber']->getData(), 'phonenumber')
        );

        $this->assertEquals(($count + 1), $this->connection->count());

        $this->connection->clear();
    }

    public function testCount(): void
    {
        $coll = new Doctrine_Collection($this->connection->getTable('User'));
        $this->assertCount(0, $coll);
        $coll[0];
        $this->assertCount(1, $coll);
    }

    public function testGenerator(): void
    {
        $coll = new Doctrine_Collection($this->objTable);
        $coll->setKeyColumn('name');

        $user       = new User();
        $user->name = 'name';
        $coll->add($user);

        $this->assertTrue($coll['name'] === $user);

        $this->connection->getTable('email')->setAttribute(Doctrine_Core::ATTR_COLL_KEY, 'address');
        $emails = $this->connection->getTable('email')->findAll();
        foreach ($emails as $k => $v) {
            $this->assertIsString($k);
        }
    }

    public function testFetchCollectionWithIdAsIndex(): void
    {
        $user = new User();
        $user->attribute(Doctrine_Core::ATTR_COLL_KEY, 'id');

        $users = $user->getTable()->findAll();
        self::assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertFalse($users->contains(0));
        $this->assertCount(8, $users);
    }

    public function testFetchCollectionWithNameAsIndex(): void
    {
        $user = new User();
        $user->attribute(Doctrine_Core::ATTR_COLL_KEY, 'name');

        $users = $user->getTable()->findAll();
        self::assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertFalse($users->contains(0));
        $this->assertCount(8, $users);
    }

    public function testFetchMultipleCollections(): void
    {
        $this->connection->clear();

        $user = new User();
        $user->attribute(Doctrine_Core::ATTR_COLL_KEY, 'id');
        $phonenumber = new Phonenumber();
        $phonenumber->attribute(Doctrine_Core::ATTR_COLL_KEY, 'id');


        $q     = new Doctrine_Query();
        $users = $q->from('User u, u.Phonenumber p')->execute();
        self::assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertFalse($users->contains(0));
        $this->assertCount(8, $users);

        $this->assertEquals('zYne', $users[4]->name);

        $this->assertEquals(false, $users[4]->Phonenumber[0]->exists());
        $this->assertEquals(false, $users[4]->Phonenumber[1]->exists());
    }

    public function testCustomManagerCollectionClass(): void
    {
        $manager = Doctrine_Manager::getInstance();
        $manager->setAttribute(Doctrine_Core::ATTR_COLLECTION_CLASS, 'MyCollection');

        $user = new User();
        $this->assertInstanceOf(MyCollection::class, $user->Phonenumber);

        $manager->setAttribute(Doctrine_Core::ATTR_COLLECTION_CLASS, 'Doctrine_Collection');
    }

    public function testCustomConnectionCollectionClass(): void
    {
        $conn = Doctrine_Core::getTable('Phonenumber')->getConnection();
        $conn->setAttribute(Doctrine_Core::ATTR_COLLECTION_CLASS, 'MyConnectionCollection');

        $user = new User();
        $this->assertInstanceOf(MyConnectionCollection::class, $user->Phonenumber);

        $conn->unsetAttribute(Doctrine_Core::ATTR_COLLECTION_CLASS);
    }

    public function testCustomTableCollectionClass(): void
    {
        $userTable = Doctrine_Core::getTable('Phonenumber');
        $userTable->setAttribute(Doctrine_Core::ATTR_COLLECTION_CLASS, 'MyPhonenumberCollection');

        $user = new User();
        $this->assertInstanceOf(MyPhonenumberCollection::class, $user->Phonenumber);

        $userTable->unsetAttribute(Doctrine_Core::ATTR_COLLECTION_CLASS);
    }
}

class MyCollection extends Doctrine_Collection
{
}

class MyConnectionCollection extends MyCollection
{
}

class MyPhonenumberCollection extends MyConnectionCollection
{
}
