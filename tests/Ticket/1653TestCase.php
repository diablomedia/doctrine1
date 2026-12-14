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
 * Doctrine_Ticket_1653TestCase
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
class Doctrine_Ticket_1653TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables   = array();
        $this->tables[] = 'Ticket_1653_User';
        $this->tables[] = 'Ticket_1653_Email';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testValidate(): void
    {
        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);

        $user = new Ticket_1653_User();
        $mail = new Ticket_1653_Email();

        $user->id       = 1;
        $user->name     = 'floriank';
        $user->emails[] = $mail;

        //explicit call of isValid() should return false since $mail->address is null

        $this->assertFalse($user->isValid(true));

        //reset validation to default for further testcases
        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }

    public static function collectionOrders(): iterable
    {
        yield 'invalid collection first' => array('emails', 'otherEmails');
        yield 'invalid collection last' => array('otherEmails', 'emails');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('collectionOrders')]
    public function testDeepValidationRetainsChildErrorsAcrossCollections(string $first, string $second): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        $table = $this->conn->getTable('Ticket_1653_User');
        $table->hasMany('Ticket_1653_Email as otherEmails', array('local' => 'id', 'foreign' => 'user_id'));
        $user              = $table->create(array('id' => 1, 'name' => 'Ada'));
        $invalid           = new Ticket_1653_Email();
        $valid             = new Ticket_1653_Email();
        $valid->address    = 'ada@example.org';
        $emails            = array('emails' => $invalid, 'otherEmails' => $valid);
        $user->{$first}[]  = $emails[$first];
        $user->{$second}[] = $emails[$second];

        $state = $user->state();
        self::assertTrue($user->isValid());
        self::assertFalse($user->isValid(true));
        self::assertSame($state, $user->state());
        self::assertSame(array('notnull'), $invalid->getErrorStack()->toArray()['address']);

        $invalid->address = 'other@example.org';
        self::assertTrue($user->isValid(true));
    }

    public function testModified(): void
    {
        $user           = new Ticket_1653_User();
        $mail           = new Ticket_1653_Email();
        $mail->address  = 'test';
        $user->emails[] = $mail;

        // Should return true since one of its relationships is modified
        $this->assertTrue($user->isModified(true));

        $user = new Ticket_1653_User();
        $this->assertFalse($user->isModified(true));
        $user->name = 'floriank';
        $this->assertTrue($user->isModified(true));
    }
}

/**
 * @property int|string|null $id
 * @property Doctrine_Collection $emails
 * @property string|null $name
 */
class Ticket_1653_User extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->hasMany('Ticket_1653_Email as emails', array('local' => 'id',
                                                  'foreign'         => 'user_id',
                                                  'cascade'         => array('delete')));
    }

    protected function validate()
    {
        if ($this->name == 'test') {
            $this->getErrorStack()->add('badName', 'No testnames allowed!');
        }
    }
}

/**
 * @property string|null $address
 */
class Ticket_1653_Email extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('user_id', 'integer');
        $this->hasColumn('address', 'string', 255, array('notnull' => true));
    }

    public function setUp()
    {
        $this->hasOne('Ticket_1653_User as user', array('local' => 'user_id',
                                                  'foreign'     => 'id',
                                                  'cascade'     => array('delete')));
    }
}
