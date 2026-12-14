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
 * Doctrine_Ticket_255TestCase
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
class Doctrine_Ticket_255TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Ticket_255_User');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testValidationRejectsOnlyTheDuplicatePair(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        $table = $this->conn->getTable('Ticket_255_User');
        $table->create(array('username' => 'ada', 'email_address' => 'a@example.com'))->save();
        $table->create(array('username' => 'ada', 'email_address' => 'b@example.com'))->save();
        $table->create(array('username' => 'bob', 'email_address' => 'a@example.com'))->save();

        $duplicate = $table->create(array('username' => 'ada', 'email_address' => 'a@example.com'));
        try {
            $duplicate->save();
            $this->fail('The username and email pair should be unique.');
        } catch (Doctrine_Validator_Exception $e) {
            $this->assertContains($duplicate, $e->getInvalidRecords());
        }
        $this->assertCount(3, $table);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testDatabaseEnforcesUniquePairOnUpdateWithoutValidation(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
        $table = $this->conn->getTable('Ticket_255_User');
        $table->create(array('username' => 'ada', 'email_address' => 'a@example.com'))->save();
        $user = $table->create(array('username' => 'ada', 'email_address' => 'b@example.com'));
        self::assertInstanceOf(Ticket_255_User::class, $user);
        $user->save();
        $user->email_address = 'a@example.com';
        try {
            $user->save();
            $this->fail('Updating the second user should violate the composite unique index.');
        } catch (Doctrine_Connection_Exception $e) {
            $this->assertSame(23000, $e->getCode(), $e->getMessage());
        }
        $this->conn->clear();
        $reloaded = $table->find($user->id);
        self::assertInstanceOf(Ticket_255_User::class, $reloaded);
        $this->assertSame('b@example.com', $reloaded->email_address);
    }

    public function testTest2(): void
    {
        $dbh  = new Doctrine_Adapter_Mock('mysql');
        $conn = Doctrine_Manager::connection($dbh);
        $sql  = $conn->export->exportClassesSql(array('Ticket_255_User'));

        $this->assertEquals('CREATE TABLE ticket_255__user (id BIGINT AUTO_INCREMENT, username VARCHAR(255), email_address VARCHAR(255), password VARCHAR(255), UNIQUE INDEX username_email_address_unqidx_idx (username, email_address), PRIMARY KEY(id)) ENGINE = INNODB', $sql[0]);
    }
}

/**
 * @property int|string|null $id
 * @property string|null $email_address
 */
class Ticket_255_User extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('username', 'string', 255);
        $this->hasColumn('email_address', 'string', 255);
        $this->hasColumn('password', 'string', 255);

        $this->unique(array('username', 'email_address'));
    }
}
