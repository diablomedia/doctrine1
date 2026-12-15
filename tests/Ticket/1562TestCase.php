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
 * Doctrine_Ticket_1562TestCase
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
class Doctrine_Ticket_1562TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Ticket_1562_User';
        parent::prepareTables();
    }

    public function testTest(): void
    {
        $table = Doctrine_Core::getTable('Ticket_1562_User');
        $this->assertEquals('Ticket_1562_UserTable', get_class($table));
        $user = new Ticket_1562_User();
        $this->assertEquals('Ticket_1562_Template::getTestAccessor', $user->getTestAccessor());
        $this->assertEquals('Ticket_1562_Template::getTestAccessorTableProxy', $table->getTestAccessor());

        $this->expectException(Doctrine_Record_Exception::class);
        $user->invalidMethod();
    }

    public function testTemplateMethodPropagatesException(): void
    {
        $table = Doctrine_Core::getTable('Ticket_1562_User');
        $this->expectException(Doctrine_Exception::class);
        $this->expectExceptionMessage('Test');
        $table->getTestAccessor2();
    }
}

class Ticket_1562_User extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('username', 'string', 255);
        $this->hasColumn('password', 'string', 255);
    }

    public function setUp()
    {
        $this->actAs('Ticket_1562_Template');
    }
}

class Ticket_1562_UserTable extends Doctrine_Table {}

class Ticket_1562_Template extends Doctrine_Template
{
    public function getTestAccessor(): string
    {
        return __METHOD__;
    }

    public function getTestAccessorTableProxy(): string
    {
        return __METHOD__;
    }

    public function getTestAccessor2TableProxy(): never
    {
        throw new Doctrine_Exception('Test');
    }
}
