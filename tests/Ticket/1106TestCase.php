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
 * Doctrine_Ticket_1106TestCase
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
class Doctrine_Ticket_1106TestCase extends Doctrine_UnitTestCase
{
    /** @var int|string */
    protected $user_id;

    public function prepareTables(): void
    {
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $user                 = new User();
        $user->name           = 'John';
        $user->Group[0]->name = 'Original Group';
        $user->save();

        $this->user_id = $user['id'];
    }

    public function testAfterOriginalSave(): void
    {
        $user = Doctrine_Query::create()->from('User u, u.Group')->fetchOne();
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('John', $user->name);
        $this->assertEquals('Original Group', $user->Group[0]->name);
    }

    public function testModifyRelatedRecord(): void
    {
        $user = Doctrine_Query::create()->from('User u, u.Group')->fetchOne();
        self::assertInstanceOf(User::class, $user);

        // Modify Record
        $user->name           = 'Stephen';
        $user->Group[0]->name = 'New Group';

        // Test After change and before save
        $this->assertEquals('Stephen', $user->name);
        $this->assertEquals('New Group', $user->Group[0]->name);

        $user->save();

        // Test after save
        $this->assertEquals('Stephen', $user->name);
        $this->assertEquals('New Group', $user->Group[0]->name);
    }

    public function testQueryAfterSave(): void
    {
        $user = Doctrine_Query::create()->from('User u, u.Group')->fetchOne();
        self::assertInstanceOf(User::class, $user);

        // Modify Record
        $user->name           = 'Stephen';
        $user->Group[0]->name = 'New Group';
        $user->save();
        $this->conn->clear();
        $user = Doctrine_Core::getTable('User')->find($this->user_id);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('Stephen', $user->name);
        $this->assertEquals('New Group', $user->Group[0]->name);
    }
}
