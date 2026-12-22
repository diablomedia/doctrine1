<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;

#[Group('relation')]
#[Group('database')]
final class Doctrine_Relation_CollectionAssignmentTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['TestUser', 'TestMovie', 'TestMovieUserBookmark', 'TestMovieUserVote'];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->conn->exec("INSERT INTO test_user (id, name) VALUES (1, 'Ada')");
        $this->conn->exec("INSERT INTO test_movie (id, name) VALUES (1, 'A'), (2, 'B'), (3, 'C')");
    }

    public function testAssigningQueryResultsPersistsLinksAfterReload(): void
    {
        $user = $this->conn->queryOne('FROM TestUser');
        $this->assertCount(0, $user->UserBookmarks);
        $movies = $this->conn->query('FROM TestMovie m WHERE m.id <= 2');
        $user->UserBookmarks = $movies;
        $user->save();
        $user->save();

        $this->conn->clear();
        $reloaded = $this->conn->queryOne('FROM TestUser');
        $this->assertEqualsCanonicalizing([1, 2], $reloaded->UserBookmarks->getPrimaryKeys());
        $this->assertCount(0, $reloaded->UserVotes);
        $this->assertSame(2, $this->conn->getTable('TestMovieUserBookmark')->count());
    }

    public function testReplacingAnUnloadedRelationRetainsSharedLinksAndClearsOmittedOnes(): void
    {
        $this->conn->exec('INSERT INTO test_movie_user_bookmark (user_id, movie_id) VALUES (1, 1), (1, 2)');
        $user = $this->conn->queryOne('FROM TestUser');
        $this->assertFalse($user->hasReference('UserBookmarks'));
        $movies = $this->conn->query('FROM TestMovie m WHERE m.id >= 2 ORDER BY m.id');
        $movies[0]->name = 'Edited';
        $user->set('UserBookmarks', $movies);

        $this->assertSame('Edited', $movies[0]->name);
        $this->assertSame([3], array_column($user->UserBookmarks->getInsertDiff(), 'id'));
        $this->assertSame([1], array_column($user->UserBookmarks->getDeleteDiff(), 'id'));
        $user->save();
        $this->assertSame('Edited', $this->conn->fetchOne('SELECT name FROM test_movie WHERE id = 2'));
        $this->assertSame([2, 3], $this->conn->fetchColumn('SELECT movie_id FROM test_movie_user_bookmark ORDER BY movie_id'));

        $user['UserBookmarks'] = $this->conn->query('FROM TestMovie m WHERE m.id = 99');
        $user->save();
        $this->assertSame(0, $this->conn->getTable('TestMovieUserBookmark')->count());
        $this->assertSame(3, $this->conn->getTable('TestMovie')->count());
    }

    public function testOneQueryResultCanBeAssignedToTwoNewUsers(): void
    {
        $movies = $this->conn->query('FROM TestMovie m WHERE m.id <= 2');
        foreach (['Ben', 'Cam'] as $name) {
            $user = new TestUser();
            $user->name = $name;
            $user->UserBookmarks = $movies;
            $user->save();
        }

        $this->assertNull($movies->getReference());
        $this->assertSame(4, $this->conn->getTable('TestMovieUserBookmark')->count());
    }

    public function testReplacementSupersedesUnlinksAndRestoresTableSettings(): void
    {
        $this->conn->exec('INSERT INTO test_movie_user_bookmark (user_id, movie_id) VALUES (1, 1), (1, 2)');
        $user = $this->conn->queryOne('FROM TestUser');
        $movies = $this->conn->query('FROM TestMovie m INDEXBY m.name WHERE m.id = 1');
        $table = $this->conn->getTable('TestMovie');
        $table->setAttribute(Doctrine_Core::ATTR_LOAD_REFERENCES, false);
        $original = $table->getAttributes();

        $user->unlink('UserBookmarks', 1);
        $user->UserBookmarks = $movies;
        $this->assertSame($original, $table->getAttributes());
        $this->assertSame('name', $user->UserBookmarks->getKeyColumn());
        $this->assertSame($movies['A'], $user->UserBookmarks['A']);
        $user->save();
        $this->assertSame([1], $this->conn->fetchColumn('SELECT movie_id FROM test_movie_user_bookmark'));
    }

    public function testAssigningAnotherRelationDoesNotShareItsSnapshot(): void
    {
        $this->conn->exec('INSERT INTO test_movie_user_vote (user_id, movie_id) VALUES (1, 1)');
        $user = $this->conn->queryOne('FROM TestUser');
        $user->UserBookmarks = $user->UserVotes;
        $user->UserBookmarks[] = $this->conn->queryOne('FROM TestMovie m WHERE m.id = 2');
        $user->save();

        $this->assertSame([1, 2], $this->conn->fetchColumn('SELECT movie_id FROM test_movie_user_bookmark ORDER BY movie_id'));
        $this->assertSame([1], $this->conn->fetchColumn('SELECT movie_id FROM test_movie_user_vote'));
    }

    public function testFilteredJoinDoesNotReplaceLinksUntilExplicitAssignment(): void
    {
        $this->conn->exec('INSERT INTO test_movie_user_bookmark (user_id, movie_id) VALUES (1, 1), (1, 2)');
        $before = $this->conn->count();
        $users = $this->conn->query('FROM TestUser u LEFT JOIN u.UserBookmarks m WITH m.id = 1');
        $user = $users[0];
        $this->assertCount(1, $user->UserBookmarks);
        $this->assertSame($before + 1, $this->conn->count());
        $user->save();
        $this->assertSame(2, $this->conn->getTable('TestMovieUserBookmark')->count());

        $user->UserBookmarks = $this->conn->query('FROM TestMovie m WHERE m.id = 3');
        $user->save();
        $this->assertSame([3], $this->conn->fetchColumn('SELECT movie_id FROM test_movie_user_bookmark'));
    }
}
