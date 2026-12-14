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
 * Doctrine_Ticket_DC187TestCase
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
class Doctrine_Ticket_DC187TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Ticket_DC187_User');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testOnlyLiveRecordsParticipateInTheUniqueCheck(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        $table      = $this->conn->getTable('Ticket_DC187_User');
        $attributes = array('username' => 'ada', 'email' => 'ada@example.com');
        $original   = $table->create($attributes);
        self::assertInstanceOf(Ticket_DC187_User::class, $original);
        $original->save();
        $original->delete();
        $this->conn->clear();

        $replacement = $table->create($attributes);
        self::assertInstanceOf(Ticket_DC187_User::class, $replacement);
        $replacement->save();
        $this->assertNotEquals($original->id, $replacement->id);
        $duplicate = $table->create($attributes);
        try {
            $duplicate->save();
            $this->fail('A second live record with the same username and email should be rejected.');
        } catch (Doctrine_Validator_Exception $e) {
            $this->assertContains($duplicate, $e->getInvalidRecords());
        }

        $rows = $this->conn->fetchColumn('SELECT deleted_at FROM ' . $table->getTableName() . ' ORDER BY id');
        $this->assertCount(2, $rows);
        $this->assertNotNull($rows[0]);
        $this->assertNull($rows[1]);
    }
}

/**
 * @property int|string|null $id
 */
class Ticket_DC187_User extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('username', 'string', 255);
        $this->hasColumn('email', 'string', 255);
        $this->hasColumn('password', 'string', 255);

        $this->unique(
            array('username', 'email'),
            array('where' => 'deleted_at IS NULL'),
            false
        );
    }

    public function setUp()
    {
        $this->actAs('SoftDelete');
    }
}
