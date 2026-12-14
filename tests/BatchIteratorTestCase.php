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
 * Doctrine_BatchIteratorTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_BatchIteratorTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array(...self::USER_TABLES, 'Address', 'EntityAddress');
        parent::prepareTables();
    }

    public function testIterator(): void
    {
        $graph    = new Doctrine_Query($this->connection);
        $entities = $graph->query('FROM Entity');
        $i        = 0;
        foreach ($entities as $entity) {
            $this->assertEquals('string', gettype($entity->name));
            $i++;
        }
        $this->assertTrue($i == $entities->count());

        $user = $graph->query('FROM User ORDER BY id');
        $this->assertCount(1, $user[1]->Group);
        foreach ($user[1]->Group as $group) {
            $this->assertTrue(is_string($group->name));
        }

        $user       = new User();
        $user->name = 'tester';

        $user->Address[0]->address = 'street 1';
        $user->Address[1]->address = 'street 2';

        $this->assertEquals('tester', $user->name);
        $this->assertEquals('street 1', $user->Address[0]->address);
        $this->assertEquals('street 2', $user->Address[1]->address);

        $a = array();
        foreach ($user->Address as $address) {
            $a[] = $address->address;
        }
        $this->assertEquals(array('street 1', 'street 2'), $a);

        $user->save();

        $this->connection->clear();
        $user = $this->connection->queryOne('FROM User u LEFT JOIN u.Address a WHERE u.id = ? ORDER BY a.id', array($user->id));
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('tester', $user->name);
        $this->assertEquals('street 1', $user->Address[0]->address);
        $this->assertEquals('street 2', $user->Address[1]->address);

        $user = $user->getTable()->find($user->id);
        self::assertInstanceOf(User::class, $user);
        $a = array();
        foreach ($user->Address as $address) {
            $a[] = $address->address;
        }
        $this->assertEquals(array('street 1', 'street 2'), $a);


        $this->assertCount(9, $graph->query('FROM User'));
    }
}
