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
 * Doctrine_Record_State_TestCase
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
class Doctrine_Record_SynchronizeTestCase extends Doctrine_UnitTestCase
{
    protected $previous_group;

    public function prepareTables()
    {
        parent::prepareTables();
    }

    public function prepareData()
    {
        $user                              = new User();
        $user->name                        = 'John';
        $user->Email->address              = 'john@mail.com';
        $user->Phonenumber[0]->phonenumber = '555 123';
        $user->Phonenumber[1]->phonenumber = '555 448';
        $user->save();

        # Create an existing group
        $group       = new Group();
        $group->name = 'Group One';
        $group->save();
        $this->previous_group = $group['id'];
    }

    public function testSynchronizeRecord(): void
    {
        $user      = Doctrine_Query::create()->from('User u, u.Email, u.Phonenumber')->fetchOne();
        $userArray = $user->toArray(true);
        $this->assertEquals(2, $user->Phonenumber->count());
        $this->assertEquals('555 123', $user->Phonenumber[0]->phonenumber);

        // modify a Phonenumber
        $userArray['Phonenumber'][0]['phonenumber'] = '555 321';

        // delete a Phonenumber
        array_pop($userArray['Phonenumber']);

        // add group
        $userArray['Group'][]['name'] = 'New Group'; # This is a n-m relationship
        // add a group which exists
        $userArray['Group'][1]['_identifier'] = $this->previous_group; # This is a n-m relationship where the group was made in prepareData

        $user->synchronizeWithArray($userArray);
        $this->assertEquals(1, $user->Phonenumber->count());
        $this->assertEquals('555 321', $user->Phonenumber[0]->phonenumber);
        $this->assertEquals('New Group', $user->Group[0]->name);
        $this->assertEquals('Group One', $user->Group[1]->name);

        // change Email
        $userArray['Email']['address'] = 'johndow@mail.com';
        $user->synchronizeWithArray($userArray);

        $this->assertEquals('johndow@mail.com', $user->Email->address);

        $user->save();
    }

    private function saveChanges(): void
    {
        $user      = Doctrine_Query::create()->from('User u, u.Email, u.Phonenumber')->fetchOne();
        $userArray = $user->toArray(true);
        $userArray['Phonenumber'][0]['phonenumber'] = '555 321';

        // delete a Phonenumber
        array_pop($userArray['Phonenumber']);

        // add group
        $userArray['Group'][]['name'] = 'New Group'; # This is a n-m relationship
        // add a group which exists
        $userArray['Group'][1]['_identifier'] = $this->previous_group; # This is a n-m relationship where the group was made in prepareData

        $user->synchronizeWithArray($userArray);
        $userArray['Email']['address'] = 'johndow@mail.com';
        $user->synchronizeWithArray($userArray);
        $user->save();
        $this->conn->clear();
    }

    public function testSynchronizeAfterSaveRecord(): void
    {
        $this->saveChanges();
        $user = Doctrine_Query::create()->from('User u, u.Group g, u.Email e, u.Phonenumber p')->fetchOne();
        $this->assertEquals(1, $user->Phonenumber->count());
        $this->assertEquals('555 321', $user->Phonenumber[0]->phonenumber);
        $this->assertEquals('johndow@mail.com', $user->Email->address);
        $this->assertEquals(2, $user->Group->count());
        // Order gets changed on fetch, need to check if both groups exist
        foreach ($user->Group as $group) {
            $groups[] = $group->name;
        }
        $this->assertTrue(in_array('Group One', $groups));
        $this->assertTrue(in_array('New Group', $groups));
    }

    public function testSynchronizeAddRecord(): void
    {
        $this->saveChanges();
        $user                       = Doctrine_Query::create()->from('User u, u.Email, u.Phonenumber')->fetchOne();
        $userArray                  = $user->toArray(true);
        $userArray['Phonenumber'][] = array('phonenumber' => '333 238');

        $user->synchronizeWithArray($userArray);

        $this->assertEquals(2, $user->Phonenumber->count());
        $this->assertEquals('333 238', $user->Phonenumber[1]->phonenumber);
        $user->save();
    }

    public function testSynchronizeAfterAddRecord(): void
    {
        $this->saveChanges();
        $user = $this->conn->queryOne('FROM User u, u.Email, u.Phonenumber');
        $data = $user->toArray(true);
        $data['Phonenumber'][] = ['phonenumber' => '333 238'];
        $user->synchronizeWithArray($data);
        $user->save();
        $this->conn->clear();
        $user   = Doctrine_Query::create()->from('User u, u.Email, u.Phonenumber')->fetchOne();
        $phones = array();

        $this->assertEquals(2, $user->Phonenumber->count());
        foreach ($user->Phonenumber as $phone) {
            $phones[] = $phone->phonenumber;
        }
        $this->assertTrue(in_array('333 238', $phones));
        $this->assertTrue(in_array('555 321', $phones));
    }

    public function testSynchronizeRemoveRecord(): void
    {
        $user      = Doctrine_Query::create()->from('User u, u.Email, u.Phonenumber')->fetchOne();
        $userArray = $user->toArray(true);
        unset($userArray['Phonenumber']);
        unset($userArray['Email']);
        unset($userArray['email_id']);

        $user->synchronizeWithArray($userArray);
        $this->assertEquals(0, $user->Phonenumber->count());
        $this->assertTrue(!isset($user->Email));
        $user->save();
    }

    public function testSynchronizeAfterRemoveRecord(): void
    {
        $this->saveChanges();
        $user = $this->conn->queryOne('FROM User u, u.Email, u.Phonenumber');
        $data = $user->toArray(true);
        unset($data['Phonenumber'], $data['Email'], $data['email_id']);
        $user->synchronizeWithArray($data);
        $user->save();
        $this->conn->clear();
        $user = Doctrine_Query::create()->from('User u, u.Email, u.Phonenumber')->fetchOne();
        $this->assertEquals(0, $user->Phonenumber->count());
        $this->assertTrue(!isset($user->Email));
    }
}
