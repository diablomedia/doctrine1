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
 * Doctrine_Ticket_1436TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1436TestCase extends Doctrine_UnitTestCase
{
    /** @var int|string */
    protected $group_one;
    /** @var int|string */
    protected $group_two;
    /** @var int|string */
    protected $group_three;

    public function prepareTables(): void
    {
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $user       = new User();
        $user->name = 'John';
        $user->save();

        # Create existing groups
        $group       = new Group();
        $group->name = 'Group One';
        $group->save();
        $this->group_one = $group['id'];

        $group       = new Group();
        $group->name = 'Group Two';
        $group->save();
        $this->group_two = $group['id'];

        $group       = new Group();
        $group->name = 'Group Three';
        $group->save();
        $this->group_three = $group['id'];
    }

    private function addLinks(): void
    {
        $user = Doctrine_Query::create()->from('User u')->fetchOne();
        self::assertInstanceOf(User::class, $user);
        $userArray = array(
            'Group' => array(
                $this->group_one,
                $this->group_two,
            ),
        );

        $user->synchronizeWithArray($userArray);

        $user->save();
    }

    public function testSynchronizeAddMNLinks(): void
    {
        $this->addLinks();
        $this->assertCount(2, $this->conn->query('FROM Groupuser'));
    }
    public function testSynchronizeAddMNLinksAfterSave(): void
    {
        $this->addLinks();
        $user = Doctrine_Query::create()->from('User u, u.Group g')->fetchOne();
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('Group One', $user->Group[0]->name);
        $this->assertEquals('Group Two', $user->Group[1]->name);
        $this->assertTrue(!isset($user->Group[2]));
    }
    public function testSynchronizeChangeMNLinks(): void
    {
        $this->addLinks();
        $user = Doctrine_Query::create()->from('User u, u.Group g')->fetchOne();
        self::assertInstanceOf(User::class, $user);
        $userArray = array(
            'Group' => array(
                $this->group_two,
                $this->group_three,
            ),
        );

        $user->synchronizeWithArray($userArray);

        $this->assertTrue(!isset($user->Groups));

        $user->save();

        $user->refresh();
        $user->loadReference('Group');

        $this->assertEquals('Group Two', $user->Group[0]->name);
        $this->assertEquals('Group Three', $user->Group[1]->name);
        $this->assertTrue(!isset($user->Group[2]));
    }

    public function testFromArray(): void
    {
        $user      = new User();
        $userArray = array('Group' => array($this->group_two, $this->group_three));
        $user->fromArray($userArray);
        $this->assertEquals('Group Two', $user->Group[0]->name);
        $this->assertEquals('Group Three', $user->Group[1]->name);
    }

    public function testSynchronizeMNRecordsDontDeleteAfterUnlink(): void
    {
        $group = Doctrine_Core::getTable('Group')->find($this->group_one);
        self::assertInstanceOf(Group::class, $group);

        $this->assertTrue(!empty($group));
        $this->assertEquals('Group One', $group->name);
    }
}
