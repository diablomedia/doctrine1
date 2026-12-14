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
 * Doctrine_Record_FromArrayTestCase
 *
 * @package     Doctrine
 * @author      Stephen Ostrow <sostrow@sowebdesigns.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('record')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Record_FromArrayTestCase extends Doctrine_UnitTestCase
{
    /** @var int|string */
    protected $previous_group;

    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        # Create an existing group
        $group       = new Group();
        $group->name = 'Group One';
        $group->save();
        $this->previous_group = $group['id'];
    }

    private function createUserFromArray(): User
    {
        $user                = new User();
        $data                = $user->toArray();
        $data['Phonenumber'] = array(array('phonenumber' => '555 321'));
        $data['Email']       = array('address' => 'johndow@mail.com');
        $data['Group']       = array(array('name' => 'New Group'), array('_identifier' => $this->previous_group));
        $user->fromArray($data);

        return $user;
    }

    public function testFromArrayRecord(): void
    {
        $user = $this->createUserFromArray();
        $this->assertEquals(1, $user->Phonenumber->count());
        $this->assertEquals('555 321', $user->Phonenumber[0]->phonenumber);
        $this->assertEquals('New Group', $user->Group[0]->name);
        $this->assertEquals('Group One', $user->Group[1]->name);

        $user->save();
    }

    public function testFromArrayAfterSaveRecord(): void
    {
        $this->createUserFromArray()->save();
        $this->conn->clear();
        $user = Doctrine_Query::create()->from('User u, u.Email, u.Phonenumber, u.Group')->fetchOne();
        self::assertInstanceOf(User::class, $user);

        $this->assertEquals(1, $user->Phonenumber->count());
        $this->assertEquals('555 321', $user->Phonenumber[0]->phonenumber);
        $this->assertEquals('johndow@mail.com', $user->Email->address);
        $this->assertEqualsCanonicalizing(array('New Group', 'Group One'), array_column($user->Group->getData(), 'name'));
        $this->assertCount(2, $this->conn->query('FROM Group'));
    }
}
