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
 * Doctrine_Ticket_1296TestCase
 *
 * @package     Doctrine
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1296TestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
        $org       = new NewTicket_Organization();
        $org->name = 'Inc.';
        $org->save();
    }

    public function prepareTables(): void
    {
        $this->tables = array(
                'NewTicket_Organization',
                'NewTicket_Role',
                );
        parent::prepareTables();
    }

    private function assertTransactionLevel(int $level): void
    {
        $this->assertSame($level, $this->conn->getTransactionLevel());
        $this->assertSame(0, $this->conn->transaction->getInternalTransactionLevel());
        self::assertInstanceOf(PDO::class, $this->dbh);
        $this->assertSame($level > 0, $this->dbh->inTransaction());
    }

    public function testAddDuplicateOrganisation(): void
    {
        $this->assertTransactionLevel(0);
        $this->conn->beginTransaction();
        $this->assertTransactionLevel(1);

        $org       = new NewTicket_Organization();
        $org->name = 'Inc.';
        try {
            $org->save();
            $this->fail('Unique violation not reported.');
        } catch (Doctrine_Connection_Exception $e) {
            $this->assertSame(23000, $e->getCode(), $e->getMessage());
            $this->assertTransactionLevel(1);
            $this->conn->rollback();
        }

        $this->assertTransactionLevel(0);
        $this->assertCount(1, $org->getTable());
        try {
            $this->conn->commit();
            $this->fail('Commit should fail after rollback.');
        } catch (Doctrine_Transaction_Exception $e) {
            $this->assertTransactionLevel(0);
        }
    }

    public function testAddRole(): void
    {
        $this->assertTransactionLevel(0);
        $this->conn->beginTransaction();
        $this->assertTransactionLevel(1);
        $role       = new NewTicket_Role();
        $role->name = 'foo';
        $role->save();
        $this->assertTransactionLevel(1);
        $this->assertIsNumeric($role->id);

        $this->conn->commit();
        $this->assertTransactionLevel(0);
        $this->conn->clear();
        $reloaded = $role->getTable()->find($role->id);
        self::assertInstanceOf(NewTicket_Role::class, $reloaded);
        $this->assertSame('foo', $reloaded->name);
    }
}

/**
 * @property string|null $name
 */
class NewTicket_Organization extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array(
                'autoincrement' => true,
                'notnull'       => true,
                'primary'       => true,
                ));
        $this->hasColumn('name', 'string', 255, array(
                'notnull' => true,
                'unique'  => true,
                ));
    }
}

/**
 * @property int|string|null $id
 * @property string|null $name
 */
class NewTicket_Role extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, array(
                'autoincrement' => true,
                'notnull'       => true,
                'primary'       => true,
                ));
        $this->hasColumn('name', 'string', 30, array(
                'notnull' => true,
                'unique'  => true,
                ));
    }
}

class NewTicket_User
{
    public function addOrganization(string $name): void
    {
    }
}
