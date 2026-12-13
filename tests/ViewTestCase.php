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
 * Doctrine_ViewTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('behaviors')]
class Doctrine_ViewTestCase extends Doctrine_UnitTestCase
{
    public function testCreateView(): void
    {
        $query = new Doctrine_Query($this->connection);
        $query->from('User');

        $view = new Doctrine_View($query, 'MyView');

        $this->assertEquals('MyView', $view->getName());

        $this->assertTrue($view->getQuery() === $query);
        $this->assertTrue($view === $query->getView());
        $this->assertInstanceOf(Doctrine_Connection::class, $view->getConnection());

        $success = true;

        try {
            $view->create();
        } catch (Exception $e) {
            $success = false;
        }
        $this->assertTrue($success);

        $users = $view->execute();
        $count = $this->conn->count();
        $this->assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertCount(8, $users);
        $this->assertEquals('zYne', $users[0]->name);
        $this->assertEquals(Doctrine_Record::STATE_CLEAN, $users[0]->state());
        $this->assertEquals($count, $this->conn->count());

        $success = true;
        try {
            $view->drop();
        } catch (Exception $e) {
            $success = false;
        }
        $this->assertTrue($success);
    }

    public function testConstructor(): void
    {
        $query = Doctrine_Query::create()->from('User');
        $view = new Doctrine_View($query, 'users_view');
        $this->assertSame($query, $view->getQuery());
        $this->assertSame('users_view', $view->getName());
    }
}
