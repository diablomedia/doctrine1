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
 * Doctrine_Ticket_DC169TestCase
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
class Doctrine_Ticket_DC169TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Ticket_DC169_User';
        $this->tables[] = 'Ticket_DC169_Profile';
        parent::prepareTables();
    }

    public function testTest(): void
    {
        $user                = new Ticket_DC169_User();
        $user->username      = 'jwage';
        $user->password      = 'changeme';
        $user->Profile->name = 'Jonathan H. Wage';
        $user->replace();

        $this->assertTrue($user->id > 0);
        $this->assertTrue(strtotime($user->created_at) > 0);
        $this->assertTrue(strtotime($user->updated_at) > 0);
        $this->assertTrue($user->Profile->id > 0);
        $this->assertEquals($user->id, $user->Profile->user_id);

        $oldDate = $user->updated_at;

        $user->username = 'jonwage';
        sleep(1);
        $user->replace();

        $this->assertTrue($user->updated_at != $oldDate);
    }
}

/**
 * @property int|string|null $id
 * @property Ticket_DC169_Profile $Profile
 * @property string|null $created_at
 * @property string|null $password
 * @property string|null $updated_at
 * @property string|null $username
 */
class Ticket_DC169_User extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('username', 'string', 255);
        $this->hasColumn('password', 'string', 255);
    }

    public function setUp()
    {
        $this->actAs('Timestampable');

        $this->hasOne('Ticket_DC169_Profile as Profile', array(
            'local'   => 'id',
            'foreign' => 'user_id',
        ));
    }
}

/**
 * @property int|string|null $id
 * @property string|null $name
 * @property int|string|null $user_id
 */
class Ticket_DC169_Profile extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('user_id', 'integer');
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->hasOne('Ticket_DC169_User as User', array(
            'local'   => 'user_id',
            'foreign' => 'id',
        ));
    }
}
