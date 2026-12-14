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
 * Doctrine_Query_MultiJoinTestCase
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
class Doctrine_Query_MultiJoinTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Phonenumber', 'Groupuser', 'Album', 'Song', 'Book', 'Author');
        parent::prepareTables();
    }
    public function prepareData(): void
    {
        parent::prepareData();
        $query = new Doctrine_Query($this->connection);

        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);


        $album = $this->connection->create('Album');
        self::assertInstanceOf(Album::class, $album);
        $album->Song[0];

        $user->Album[0]->name = 'Damage Done';
        $user->Album[1]->name = 'Haven';

        $user->Album[0]->Song[0]->title = 'Damage Done';
        $user->Album[0]->Song[1]->title = 'The Treason Wall';
        $user->Album[0]->Song[2]->title = 'Monochromatic Stains';



        $user->Album[1]->Song[0]->title = 'Not Built To Last';
        $user->Album[1]->Song[1]->title = 'The Wonders At Your Feet';
        $user->Album[1]->Song[2]->title = 'Feast Of Burden';
        $user->Album[1]->Song[3]->title = 'Fabric';

        $user->save();

        $user = $this->objTable->find(4);



        $user = $this->connection->getTable('User')->find(5);
        self::assertInstanceOf(User::class, $user);

        $user->Album[0]->name           = 'Clayman';
        $user->Album[1]->name           = 'Colony';
        $user->Album[1]->Song[0]->title = 'Colony';
        $user->Album[1]->Song[1]->title = 'Ordinary Story';

        $user->save();
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        $user->Book[0]->name            = 'The Prince';
        $user->Book[0]->Author[0]->name = 'Niccolo Machiavelli';
        $user->Book[0]->Author[1]->name = 'Someone';
        $user->Book[1]->name            = 'The Art of War';
        $user->Book[1]->Author[0]->name = 'Someone';
        $user->Book[1]->Author[1]->name = 'Niccolo Machiavelli';


        $user->save();

        $user = $this->connection->getTable('User')->find(5);
        self::assertInstanceOf(User::class, $user);
        $user->Book[0]->name            = 'Zadig';
        $user->Book[0]->Author[0]->name = 'Voltaire';
        $user->Book[0]->Author[1]->name = 'Someone';
        $user->Book[1]->name            = 'Candide';
        $user->Book[1]->Author[0]->name = 'Someone';
        $user->Book[1]->Author[1]->name = 'Voltaire';
        $user->save();

        $this->connection->clear();
    }

    public function testInitializeData(): void
    {
        foreach (array(4 => array('Damage Done' => 3, 'Haven' => 4), 5 => array('Clayman' => 0, 'Colony' => 2)) as $id => $expected) {
            $reloaded = $this->objTable->find($id);
            self::assertInstanceOf(User::class, $reloaded);
            $albums = $reloaded->Album;
            $this->assertCount(count($expected), $albums);
            foreach ($albums as $album) {
                $this->assertArrayHasKey($album->name, $expected);
                $this->assertCount($expected[$album->name], $album->Song);
            }
        }
    }
    public function testMultipleOneToManyFetching(): void
    {
        $this->connection->clear();

        $query = new Doctrine_Query();

        $users = $query->query('FROM User.Album.Song, User.Phonenumber WHERE User.id IN (4,5) ORDER BY User.id, User.Album.name, User.Album.Song.title, User.Phonenumber.id');

        self::assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertCount(2, $users);

        $this->assertEquals(4, $users[0]->id);

        $this->assertEquals('Damage Done', $users[0]->Album[0]->name);
        $this->assertEquals('Damage Done', $users[0]->Album[0]->Song[0]->title);
        $this->assertEquals('Monochromatic Stains', $users[0]->Album[0]->Song[1]->title);
        $this->assertEquals('The Treason Wall', $users[0]->Album[0]->Song[2]->title);
        $this->assertEquals('Haven', $users[0]->Album[1]->name);
        $this->assertEquals('Fabric', $users[0]->Album[1]->Song[0]->title);
        $this->assertEquals('Feast Of Burden', $users[0]->Album[1]->Song[1]->title);
        $this->assertEquals('Not Built To Last', $users[0]->Album[1]->Song[2]->title);
        $this->assertEquals('The Wonders At Your Feet', $users[0]->Album[1]->Song[3]->title);

        $this->assertEquals(5, $users[1]->id);
        $this->assertEquals('Clayman', $users[1]->Album[0]->name);
        $this->assertEquals('Colony', $users[1]->Album[1]->name);
        $this->assertEquals('Colony', $users[1]->Album[1]->Song[0]->title);
        $this->assertEquals('Ordinary Story', $users[1]->Album[1]->Song[1]->title);

        $this->assertEquals('123 123', $users[0]->Phonenumber[0]->phonenumber);

        $this->assertEquals('123 123', $users[1]->Phonenumber[0]->phonenumber);
        $this->assertEquals('456 456', $users[1]->Phonenumber[1]->phonenumber);
        $this->assertEquals('789 789', $users[1]->Phonenumber[2]->phonenumber);
    }

    public function testInitializeMoreData(): void
    {
        $this->assertCount(4, $this->conn->query('FROM Book'));
    }
    public function testMultipleOneToManyFetching2(): void
    {
        $query = new Doctrine_Query();

        $users = $query->query('FROM User.Album.Song, User.Book.Author WHERE User.id IN (4,5) ORDER BY User.id, User.Album.name, User.Album.Song.title, User.Book.name, User.Book.Author.name');

        self::assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertCount(2, $users);

        $this->assertEquals(4, $users[0]->id);
        $this->assertEquals('Damage Done', $users[0]->Album[0]->name);
        $this->assertEquals('Damage Done', $users[0]->Album[0]->Song[0]->title);
        $this->assertEquals('Monochromatic Stains', $users[0]->Album[0]->Song[1]->title);
        $this->assertEquals('The Treason Wall', $users[0]->Album[0]->Song[2]->title);
        $this->assertEquals('Haven', $users[0]->Album[1]->name);
        $this->assertEquals('Fabric', $users[0]->Album[1]->Song[0]->title);
        $this->assertEquals('Feast Of Burden', $users[0]->Album[1]->Song[1]->title);
        $this->assertEquals('Not Built To Last', $users[0]->Album[1]->Song[2]->title);
        $this->assertEquals('The Wonders At Your Feet', $users[0]->Album[1]->Song[3]->title);

        $this->assertEquals('The Art of War', $users[0]->Book[0]->name);
        $this->assertEquals('Niccolo Machiavelli', $users[0]->Book[0]->Author[0]->name);
        $this->assertEquals('Someone', $users[0]->Book[0]->Author[1]->name);
        $this->assertEquals('The Prince', $users[0]->Book[1]->name);
        $this->assertEquals('Niccolo Machiavelli', $users[0]->Book[1]->Author[0]->name);
        $this->assertEquals('Someone', $users[0]->Book[1]->Author[1]->name);

        $this->assertEquals(5, $users[1]->id);
        $this->assertEquals('Clayman', $users[1]->Album[0]->name);
        $this->assertEquals('Colony', $users[1]->Album[1]->name);
        $this->assertEquals('Colony', $users[1]->Album[1]->Song[0]->title);
        $this->assertEquals('Ordinary Story', $users[1]->Album[1]->Song[1]->title);

        $this->assertEquals('Candide', $users[1]->Book[0]->name);
        $this->assertEquals('Someone', $users[1]->Book[0]->Author[0]->name);
        $this->assertEquals('Voltaire', $users[1]->Book[0]->Author[1]->name);
        $this->assertEquals('Zadig', $users[1]->Book[1]->name);
        $this->assertEquals('Someone', $users[1]->Book[1]->Author[0]->name);
        $this->assertEquals('Voltaire', $users[1]->Book[1]->Author[1]->name);
    }

    public function testMultipleOneToManyFetchingWithOrderBy(): void
    {
        $query = new Doctrine_Query();

        $users = $query->query('FROM User.Album.Song WHERE User.id IN (4,5) ORDER BY User.Album.Song.title DESC');
        $this->assertSame('The Wonders At Your Feet', $users[0]->Album[0]->Song[0]->title);
    }
}
