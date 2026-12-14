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
 * Doctrine_Ticket_1622TestCase
 *
 * @package     Doctrine
 * @author      floriank
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.1
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1622TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables   = array();
        $this->tables[] = 'Ticket_1622_User';
        $this->tables[] = 'Ticket_1622_UserReference';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $user       = new Ticket_1622_User();
        $user->name = 'floriank';
        $user->save();

        $user2            = new Ticket_1622_User();
        $user2->name      = 'test';
        $user2->parents[] = $user;
        $user2->save();
    }

    public function testUnlink(): void
    {
        $user  = Doctrine_Core::getTable('Ticket_1622_User')->findOneByName('floriank');
        $child = Doctrine_Core::getTable('Ticket_1622_User')->findOneByName('test');

        $user->unlink('children', $child->id);

        $this->assertTrue($user->hasReference('children'));
        $this->assertTrue($user->hasRelation('children'));
        $this->assertCount(0, $user->children);

        $user->save();

        $user->refresh();
        $this->conn->clear();
        $user = Doctrine_Core::getTable('Ticket_1622_User')->findOneByName('floriank');
        $this->assertCount(0, $user->children);
        $this->assertCount(0, $child->getTable()->find($child->id)->parents);
        $this->assertCount(2, $child->getTable()->findAll());
    }
}

/**
 * @property string|null $name
 * @property Doctrine_Collection $parents
 */
class Ticket_1622_User extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', null, array('primary' => true, 'autoincrement' => true));
        $this->hasColumn('name', 'string', 30);
    }

    public function setUp()
    {
        $this->hasMany(
            'Ticket_1622_User as parents',
            array('local'                                               => 'parent_id',
                                                'refClass'              => 'Ticket_1622_UserReference',
                                                'foreign'               => 'child_id',
                                                'refClassRelationAlias' => 'childrenLinks',
                                                )
        );

        $this->hasMany(
            'Ticket_1622_User as children',
            array('local'                                                => 'child_id',
                                                 'foreign'               => 'parent_id',
                                                 'refClass'              => 'Ticket_1622_UserReference',
                                                 'refClassRelationAlias' => 'parentLinks',
                                                 )
        );
    }
}

class Ticket_1622_UserReference extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('parent_id', 'integer', null, array('primary' => true));
        $this->hasColumn('child_id', 'integer', null, array('primary' => true));
    }
}
