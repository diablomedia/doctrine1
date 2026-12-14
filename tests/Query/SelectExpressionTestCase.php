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
 * Doctrine_Query_SelectExpressionTestCase
 * This test case is used for testing DQL SELECT expressions functionality
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('query')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Query_SelectExpressionTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
        $user       = new User();
        $user->name = 'Test';
        $user->save();
    }
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity');
        parent::prepareTables();
    }
    public function testAdditionExpression(): void
    {
        $query = new Doctrine_Query();
        $query->select('u.*, (u.id + u.id) addition');
        $query->from('User u');

        $users = $query->execute();
        $this->assertEquals(2, $users[0]->addition);
    }

    public function testSubtractionExpression(): void
    {
        $query = new Doctrine_Query();
        $query->select('u.*, (u.id - u.id) subtraction');
        $query->from('User u');

        $users = $query->execute();
        $this->assertEquals(0, $users[0]->subtraction);
    }

    public function testDivisionExpression(): void
    {
        $query = new Doctrine_Query();
        $query->select('u.*, (u.id/u.id) division');
        $query->from('User u');

        $users = $query->execute();
        $this->assertEquals(1, $users[0]->division);
    }

    public function testMultiplicationExpression(): void
    {
        $query = new Doctrine_Query();
        $query->select('u.*, (u.id * u.id) multiplication');
        $query->from('User u');

        $users = $query->execute();
        $this->assertEquals(1, $users[0]->multiplication);
    }

    public function testOrderByExpression(): void
    {
        $query = new Doctrine_Query();
        $query->select('u.*, (u.id * u.id) multiplication');
        $query->from('User u');
        $this->conn->getTable('User')->create(array('name' => 'second'))->save();
        $query->orderBy('multiplication DESC');

        $users = $query->execute();
        self::assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertEquals(array(4, 1), array_column($users->getData(), 'multiplication'));
        $this->assertSame(array('second', 'Test'), array_column($users->getData(), 'name'));
    }
}
