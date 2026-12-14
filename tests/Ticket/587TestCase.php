<?php

/**
 * Doctrine_Ticket_587TestCase
 *
 * @package     Doctrine
 * @author      David Brewer <dbrewer@secondstory.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_587TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array_merge($this->tables, array('BookmarkUser', 'Bookmark', 'Page'));
        parent::prepareTables();
    }
    public function prepareData(): void
    {
        parent::prepareData();
    }

    private function createBookmarksData(): void
    {
        $user         = new BookmarkUser();
        $user['name'] = 'Anonymous';
        $user->save();

        $pages            = new Doctrine_Collection('Page');
        $pages[0]['name'] = 'Yahoo';
        $pages[0]['url']  = 'http://www.yahoo.com';
        $pages->save();
    }

    public function testInit(): void
    {
        $this->createBookmarksData();

        $this->assertCount(1, $this->conn->query('FROM Page'));
    }

    /**
     * This test case demonstrates an issue with the identity case in the
     * Doctrine_Table class.  The brief summary is that if you create a
     * record, then delete it, then create another record with the same
     * primary keys, the record can get into a state where it is in the
     * database but may appear to be marked as TCLEAN under certain
     * circumstances (such as when it comes back as part of a collection).
     * This makes the $record->exists() method return false, which prevents
     * the record from being deleted among other things.
     */
    public function testIdentityMapAndRecordStatus(): void
    {
        $this->createBookmarksData();
        // load our user and our collection of pages
        $user = Doctrine_Query::create()->query(
            'SELECT * FROM BookmarkUser u WHERE u.name=?',
            array('Anonymous')
        )->getFirst();
        $pages = Doctrine_Query::create()->query('SELECT * FROM Page');

        // bookmark the pages (manually)
        foreach ($pages as $page) {
            $bookmark            = new Bookmark();
            $bookmark['page_id'] = $page['id'];
            $bookmark['user_id'] = $user['id'];
            $bookmark->save();
        }

        // select all bookmarks
        $bookmarks = Doctrine_Manager::connection()->query(
            'SELECT * FROM Bookmark b'
        );
        $this->assertCount(1, $bookmarks);

        // verify that they all exist
        foreach ($bookmarks as $bookmark) {
            $this->assertTrue($bookmark->exists());
        }

        // now delete them all.
        $user['Bookmarks']->delete();

        // verify count when accessed directly from database
        $bookmarks = Doctrine_Query::create()->query(
            'SELECT * FROM Bookmark'
        );
        $this->assertCount(0, $bookmarks);

        // now recreate bookmarks and verify they exist:
        foreach ($pages as $page) {
            $bookmark            = new Bookmark();
            $bookmark['page_id'] = $page['id'];
            $bookmark['user_id'] = $user['id'];
            $bookmark->save();
        }

        // select all bookmarks for the user
        $bookmarks = Doctrine_Manager::connection()->query(
            'SELECT * FROM Bookmark b'
        );
        $this->assertCount(1, $bookmarks);

        // verify that they all exist
        foreach ($bookmarks as $bookmark) {
            $this->assertTrue($bookmark->exists());
        }
    }
}
