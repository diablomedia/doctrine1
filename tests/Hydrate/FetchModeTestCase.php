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
 * Doctrine_Hydrate_FetchModeTestCase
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
class Doctrine_Hydrate_FetchModeTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Phonenumber', 'Groupuser');
        parent::prepareTables();
    }

    public function testFetchArraySupportsOneToManyRelations(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.*, p.*')->from('User u')->innerJoin('u.Phonenumber p')->where("u.name = 'zYne'");
        ;

        $users = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertTrue(is_array($users));

        $this->assertCount(1, $users);
    }
    public function testFetchArraySupportsOneToManyRelations2(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.*, p.*')->from('User u')->innerJoin('u.Phonenumber p');

        $users = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertTrue(is_array($users));

        $this->assertCount(8, $users);
    }
    public function testFetchArraySupportsOneToManyRelations3(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.*, p.*')->from('User u')->innerJoin('u.Phonenumber p')->where("u.name = 'Jean Reno'");

        $users = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertTrue(is_array($users));

        $this->assertCount(1, $users);
        $this->assertCount(3, $users[0]['Phonenumber']);
    }
    public function testFetchArraySupportsOneToOneRelations(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.*, e.*')->from('User u')->innerJoin('u.Email e')->orderBy('u.id');

        $users = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertCount(8, $users);
        $this->assertEquals('zYne@example.com', $users[0]['Email']['address']);
    }
    public function testFetchArraySupportsOneToOneRelations2(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.*, e.*')->from('User u')->innerJoin('u.Email e')->where("u.name = 'zYne'");

        $users = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertCount(1, $users);
        $this->assertEquals('zYne@example.com', $users[0]['Email']['address']);
    }

    public function testFetchRecordSupportsOneToOneRelations(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.*, e.*')->from('User u')->innerJoin('u.Email e')->orderBy('u.id');

        $users = $q->execute(array(), Doctrine_Core::HYDRATE_RECORD);
        $count = count($this->conn);

        $this->assertCount(8, $users);

        $this->assertEquals('zYne@example.com', $users[0]['Email']['address']);
        $this->assertInstanceOf(User::class, $users[0]);
        $this->assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $users[0]->state());
        $this->assertEquals(4, $users[0]->id);

        $this->assertInstanceOf(Email::class, $users[0]['Email']);
        $this->assertEquals(1, $users[0]['email_id']);

        // Make sure our query count doesn't exceed what it took
        // to execute the first query (not doing n+1 queries on relations
        // if selected in the initial query)
        $this->assertEquals(count($this->conn), $count);
    }

    public function testFetchRecordSupportsOneToManyRelations(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.*, p.*')->from('User u')->innerJoin('u.Phonenumber p');
        $users = $q->execute(array(), Doctrine_Core::HYDRATE_RECORD);
        $count = count($this->conn);

        $this->assertCount(8, $users);
        $this->assertInstanceOf(User::class, $users[0]);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $users[0]->state());
        $this->assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertInstanceOf(Doctrine_Collection::class, $users[0]->Phonenumber);

        $this->assertEquals(count($this->conn), $count);
    }

    public function testFetchRecordSupportsSimpleFetching(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.*')->from('User u');
        $users = $q->execute(array(), Doctrine_Core::HYDRATE_RECORD);
        $count = $this->conn->count();

        $this->assertCount(8, $users);
        $this->assertInstanceOf(User::class, $users[0]);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $users[0]->state());

        $this->assertEquals($count, $this->conn->count());
    }

    public function testFetchArrayNull(): void
    {
        $u          = new User();
        $u->name    = 'fetch_array_test';
        $u->created = null;
        $u->save();

        $q = new Doctrine_Query();
        $q->select('u.*')->from('User u')->where('u.id = ?');
        $users = $q->execute(array($u->id), Doctrine_Core::HYDRATE_ARRAY);
        $this->assertEquals(null, $users[0]['created']);
    }

    public function testHydrateNone(): void
    {
        $u          = new User();
        $u->name    = 'fetch_array_test';
        $u->created = null;
        $u->save();

        $q = new Doctrine_Query();
        $q->select('COUNT(u.id) num')->from('User u')->where('u.id = ?');
        $res = $q->execute(array($u->id), Doctrine_Core::HYDRATE_NONE);
        $this->assertEquals(1, $res[0][0]);
    }
}
