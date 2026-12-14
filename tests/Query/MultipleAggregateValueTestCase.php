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
 * Doctrine_Query_MultipleAggregateValueTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @author      Jonathan H. Wage <jonwage@gmail.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('query')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Query_MultipleAggregateValueTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Album', 'Book');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }
    protected function setUp(): void
    {
        parent::setUp();
        $user       = new User();
        $user->name = 'jon';

        $user->Album[0] = new Album();
        $user->Album[1] = new Album();
        $user->Album[2] = new Album();

        $user->Book[0] = new Book();
        $user->Book[1] = new Book();
        $user->save();
    }

    public function testInitData(): void
    {
        $this->assertCount(1, $this->conn->query('FROM User'));
    }

    public function testMultipleAggregateValues(): void
    {
        $query = new Doctrine_Query();
        $query->select('u.*, COUNT(DISTINCT b.id) num_books, COUNT(DISTINCT a.id) num_albums');
        $query->from('User u');
        $query->leftJoin('u.Album a, u.Book b');
        $query->where("u.name = 'jon'");
        $query->groupBy('u.id');
        $query->limit(1);

        $user = $query->execute()->getFirst();
        self::assertInstanceOf(User::class, $user);

        $this->assertSame('jon', $user->name);
        $this->assertEquals(3, $user->num_albums);
        $this->assertEquals(2, $user->num_books);
    }
    public function testMultipleAggregateValuesWithArrayFetching(): void
    {
        $query = new Doctrine_Query();
        $query->select('u.*, COUNT(DISTINCT b.id) num_books, COUNT(DISTINCT a.id) num_albums');
        $query->from('User u');
        $query->leftJoin('u.Album a, u.Book b');
        $query->where("u.name = 'jon'");
        $query->groupBy('u.id');
        $query->limit(1);

        $users = $query->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        $this->assertSame('jon', $users[0]['name']);
        $this->assertEquals(3, $users[0]['num_albums']);
        $this->assertEquals(2, $users[0]['num_books']);
    }
}
