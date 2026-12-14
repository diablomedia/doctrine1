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
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Record_SaveBlankRecordTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('MyGroup', 'MyUser', 'MyUserGroup');

        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testSaveBlankRecord(): void
    {
        $user = new MyUser();
        $user->state('TDIRTY');
        $user->save();

        $this->assertGreaterThan(0, $user->id);
        $this->conn->clear();
        $loaded = $user->getTable()->find($user->id);
        $this->assertInstanceOf(MyUser::class, $loaded);
        $this->assertNull($loaded->name);
    }

    public function testSaveBlankRecord2(): void
    {
        $group = new MyUserGroup();
        $group->state('TDIRTY');
        $group->save();

        $this->assertGreaterThan(0, $group->id);
        $this->conn->clear();
        $loaded = $group->getTable()->find($group->id);
        $this->assertInstanceOf(MyUserGroup::class, $loaded);
        $this->assertNull($loaded->user_id);
        $this->assertNull($loaded->group_id);
    }
}
