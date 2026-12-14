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
 * Doctrine_Ticket_1280TestCase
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
class Doctrine_Ticket_1280TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        //$this->tables = array();
        $this->tables[] = 'Ticket_1280_User';
        $this->tables[] = 'Ticket_1280_Group';
        parent::prepareTables();
    }

    public function testTicket(): void
    {
        $group       = new Ticket_1280_Group();
        $group->name = 'Core Dev';
        $group->save();

        $user        = new Ticket_1280_User();
        $user->Group = $group;
        $user->name  = 'jwage';
        $user->save();

        $this->assertEquals($user->group_id, $group->id);

        $user->Group = null;
        $user->save();

        $this->assertEquals(null, $user->group_id);
    }
}

/**
 * @property Ticket_1280_Group|null $Group
 * @property int|string|null $group_id
 * @property string|null $name
 */
class Ticket_1280_User extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('group_id', 'integer', 20, array(
            'notnull' => false, 'default' => null,
        ));
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->hasOne('Ticket_1280_Group as Group', array(
            'local'   => 'group_id',
            'foreign' => 'id',
        ));
    }
}


/**
 * @property int|string|null $id
 * @property string|null $name
 */
class Ticket_1280_Group extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->hasMany('Ticket_1280_User as Users', array(
            'local'   => 'id',
            'foreign' => 'group_id',
        ));
    }
}
