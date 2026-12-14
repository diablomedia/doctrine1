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
 * Doctrine_Ticket_1077TestCase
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
class Doctrine_Ticket_1077TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Ticket_1077_User';
        $this->tables[] = 'Ticket_1077_Phonenumber';
        parent::prepareTables();
    }

    public function testAutomaticAccessorsAndMutators(): void
    {
        $orig = Doctrine_Manager::getInstance()->getAttribute(Doctrine_Core::ATTR_AUTO_ACCESSOR_OVERRIDE);
        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_AUTO_ACCESSOR_OVERRIDE, true);
        $user           = new Ticket_1077_User();
        $user->username = 'jwage';
        $user->password = 'changeme';
        $user->save();
        $this->assertEquals('4cb9c8a8048fd02294477fcb1a41191a', $user->getPassword());
        $this->assertEquals('Username: jwage', $user->getUsername());
        $this->assertEquals($user->username, $user->getUsername());

        try {
            $phonenumbers = $user->Phonenumbers;
            $this->fail();
        } catch (Exception $e) {
            $this->assertEquals('Testing that getPhonenumbers() is invoked', $e->getMessage());
        }

        $numbers            = new Doctrine_Collection('Phonenumber');
        $user->Phonenumbers = $numbers;

        $this->assertSame($user->phonenumbersTest, $numbers);

        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_AUTO_ACCESSOR_OVERRIDE, $orig);
    }

    // Doctrine_Record keeps custom accessors and mutators in static maps.
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testDefiningCustomAccessorsAndMutators(): void
    {
        $user           = new Ticket_1077_User();
        $user->username = 'jwage';
        $user->password = 'changeme';
        $user->hasAccessor('username', 'usernameAccessor');
        $user->hasMutator('username', 'usernameMutator');
        $username = 'test';
        $user->usernameMutator($username);
        $this->assertEquals($user->usernameAccessor(), $user->username);
        $this->assertEquals($username, $user->usernameAccessor());
    }
}

/**
 * @property Doctrine_Collection $Phonenumbers
 * @property string|null $password
 * @property string|null $username
 */
class Ticket_1077_User extends Doctrine_Record
{
    /** @var ?Doctrine_Collection */
    public $phonenumbersTest = null;

    public function setTableDefinition()
    {
        $this->hasColumn('username', 'string', 255);
        $this->hasColumn('password', 'string', 255);
    }

    public function setUp()
    {
        $this->hasMany('Ticket_1077_Phonenumber as Phonenumbers', array('local'   => 'id',
                                                                        'foreign' => 'user_id'));
    }

    public function usernameAccessor(): ?string
    {
        return $this->_get('username');
    }

    public function usernameMutator(string $value): void
    {
        $this->_set('username', $value);
    }

    public function getPhonenumbers(): void
    {
        throw new Exception('Testing that getPhonenumbers() is invoked');
    }

    public function setPhonenumbers(Doctrine_Collection $phonenumbers): mixed
    {
        $this->phonenumbersTest = $phonenumbers;
        return $this->_set('Phonenumbers', $phonenumbers);
    }

    public function getUsername(bool $load = true): string
    {
        return 'Username: ' . $this->_get('username', $load);
    }

    public function setPassword(string $password): mixed
    {
        return $this->_set('password', md5($password));
    }

    public function getPassword(bool $load = true): ?string
    {
        return $this->_get('password', $load);
    }
}

class Ticket_1077_Phonenumber extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('phonenumber', 'string', 55);
        $this->hasColumn('user_id', 'integer');
    }

    public function setUp()
    {
        $this->hasOne('Ticket_1077_User as User', array('local'   => 'user_id',
                                                        'foreign' => 'id'));
    }
}
