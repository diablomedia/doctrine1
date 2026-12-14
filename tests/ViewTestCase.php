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
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_ViewTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testCreateView(): void
    {
        $query = new Doctrine_Query($this->connection);
        $query->from('User');

        $view = new Doctrine_View($query, 'MyView');

        $this->assertEquals('MyView', $view->getName());

        $this->assertTrue($view->getQuery() === $query);
        $this->assertTrue($view === $query->getView());
        $this->assertInstanceOf(Doctrine_Connection::class, $view->getConnection());

        $view->create();
        try {
            $this->assertTrue($this->conn->import->viewExists($view->getName()));
            $users = $view->execute();
            $count = $this->conn->count();
            $this->assertInstanceOf(Doctrine_Collection::class, $users);
            $this->assertCount(8, $users);
            $this->assertSame('zYne', $users->toKeyValueArray('id', 'name')[4]);
            $this->assertEquals(Doctrine_Record::STATE_CLEAN, $users[0]->state());
            $this->assertEquals($count, $this->conn->count());
        } finally {
            $view->drop();
        }
        $this->assertFalse($this->conn->import->viewExists($view->getName()));
    }

    public function testViewReflectsChangesToMatchingRows(): void
    {
        $query = $this->query->select('u.name')->from('User u')->where('u.id = 4');
        $view  = new Doctrine_View($query, 'filtered_users');
        $view->create();
        try {
            $this->assertSame(array('zYne'), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'name'));
            $this->conn->execute('UPDATE entity SET name = ? WHERE id = ?', array('Ada', 4));
            $this->assertSame(array('Ada'), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'name'));
        } finally {
            $view->drop();
        }
    }

    public function testConstructor(): void
    {
        $query = Doctrine_Query::create()->from('User');
        $view  = new Doctrine_View($query, 'users_view');
        $this->assertSame($query, $view->getQuery());
        $this->assertSame('users_view', $view->getName());
        $this->assertFalse($this->conn->import->viewExists('users_view'));
        $this->assertSame($query->getDql(), $view->getViewDql());
        $this->assertSame($query->getSqlQuery(), $view->getViewSql());
    }
}
