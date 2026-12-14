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
 * Doctrine_Relation_Parser_TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('relation')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Relation_ManyToMany2TestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('TestUser', 'TestMovie', 'TestMovieUserBookmark', 'TestMovieUserVote');
        parent::prepareTables();
    }

    private function insertMovies(): void
    {
        $user       = new TestUser();
        $user->name = 'test user';
        $user->save();

        $movie       = new TestMovie();
        $movie->name = 'test movie';
        $movie->save();

        $movie       = new TestMovie();
        $movie->name = 'test movie 2';
        $movie->save();

        $this->conn->clear();
    }

    private function insertBookmarkedMovie(): void
    {
        $user         = new TestUser();
        $user['name'] = 'tester';
        $user->save();

        $data                      = new TestMovie();
        $data['name']              = 'movie';
        $data['User']              = $user;
        $data['MovieBookmarks'][0] = $user;
        $data['MovieVotes'][0]     = $user;
        $data->save(); //All ok here

        $this->conn->clear();
    }

    public function testManyToManyCreateSelectAndUpdate(): void
    {
        $this->insertBookmarkedMovie();

        $q       = new Doctrine_Query();
        $newdata = $q->select('m.*')
                      ->from('TestMovie m')
                      ->execute()
                      ->getFirst();
        self::assertInstanceOf(TestMovie::class, $newdata);
        $newdata['name'] = 'movie2';
        $newdata->save();
        $this->assertSame('movie2', $newdata->name);
        $this->conn->clear();
        $this->assertSame('movie2', $this->conn->queryOne('FROM TestMovie')->name);
    }
    public function testManyToManyJoinsandSave(): void
    {
        $this->insertBookmarkedMovie();
        $q       = new Doctrine_Query();
        $newdata = $q->select('d.*, i.*, u.*, c.*')
                       ->from('TestMovie d, d.MovieBookmarks i, i.UserVotes u, u.User c')
                       ->execute()
                       ->getFirst();
        self::assertInstanceOf(TestMovie::class, $newdata);
        $newdata['MovieBookmarks'][0]['UserVotes'][0]['User']['name'] = 'user2';
        $newdata->save();
        $this->assertSame('user2', $newdata['MovieBookmarks'][0]['UserVotes'][0]['User']['name']);
        $this->conn->clear();
        $this->assertSame('user2', $this->conn->queryOne('FROM TestUser')->name);
    }

    public function testInitMoreData(): void
    {
        $this->insertMovies();
        $this->assertCount(2, $this->conn->query('FROM TestMovie'));
    }

    public function testRemovingABookmarkPreservesTheVoteForTheSameMovie(): void
    {
        $this->insertBookmarkedMovie();
        $user = $this->conn->queryOne('FROM TestUser');
        self::assertInstanceOf(TestUser::class, $user);
        $this->assertCount(1, $user->UserBookmarks);
        $this->assertSame($user->UserBookmarks[0], $user->UserVotes[0]);

        unset($user->UserBookmarks[0]);
        $user->save();
        $this->conn->clear();

        $reloaded = $this->conn->queryOne('FROM TestUser');
        self::assertInstanceOf(TestUser::class, $reloaded);
        $this->assertCount(0, $reloaded->UserBookmarks);
        $this->assertCount(1, $reloaded->UserVotes);
        $this->assertSame('movie', $reloaded->UserVotes[0]->name);
    }

    public function testManyToManyDirectLinksUpdating(): void
    {
        $this->insertMovies();
        $users = $this->conn->query("FROM TestUser u WHERE u.name = 'test user'");

        $this->assertCount(1, $users);

        $movies = $this->conn->query("FROM TestMovie m WHERE m.name IN ('test movie', 'test movie 2')");

        $this->assertCount(2, $movies);

        $this->assertEquals(0, $users[0]->UserBookmarks->count());
        $users[0]->UserBookmarks = $movies;
        $this->assertEquals(2, $users[0]->UserBookmarks->count());

        $users[0]->save();

        $this->assertEquals(2, $users[0]->UserBookmarks->count());
    }
}
