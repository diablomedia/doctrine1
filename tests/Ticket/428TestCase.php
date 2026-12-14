<?php

/**
 * Doctrine_Ticket_428TestCase
 *
 * @package     Doctrine
 * @author      Tamcy <7am.online@gmail.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_428TestCase extends Doctrine_UnitTestCase
{
    /** @var Doctrine_Collection */
    private $_albums;

    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Album', 'Song');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $albums = new Doctrine_Collection('Album');

        $albums[0]->name           = 'Revolution';
        $albums[0]->Song[0]->title = 'Revolution';
        $albums[0]->Song[1]->title = 'Hey Jude';
        $albums[0]->Song[2]->title = 'Across the Universe';
        $albums[0]->Song[3]->title = 'Michelle';
        $albums->save();
        $this->_albums = $albums;
    }

    public function testInitData(): void
    {
        // Since the tests do a $this->objTable()->clear() before each method call
        // using the User model is not recommended for this test
        $this->assertCount(4, $this->_albums[0]->Song);
    }

    public function testAggregateValueMappingSupportsLeftJoins(): void
    {
        foreach ($this->_albums as $album) {
            $album->clearRelated();
        }

        $q = new Doctrine_Query();

        $q->select('a.name, COUNT(s.id) count')->from('Album a')->leftJoin('a.Song s')->groupby('a.id');
        $albums = $q->execute();

        // Collection[0] should refer to the object with aggregate value
        $this->assertEquals(4, $albums[0]['count']);
    }
}
