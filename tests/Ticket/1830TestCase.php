<?php


#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1830TestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('Ticket_1830_Article');
        parent::prepareTables();
    }

    public function testDuplicatedParamsInSubQuery(): void
    {
        $this->connection->setAttribute(Doctrine_Core::ATTR_USE_DQL_CALLBACKS, true);

        $article                           = new Ticket_1830_Article();
        $article->Translation['en']->title = 'Node1';
        $article->save($this->connection);
        $article                           = new Ticket_1830_Article();
        $article->Translation['en']->title = 'Node2';
        $article->save($this->connection);
        $article                           = new Ticket_1830_Article();
        $article->Translation['en']->title = 'Node3';
        $article->save($this->connection);
        $article                           = new Ticket_1830_Article();
        $article->Translation['en']->title = 'Node4';
        $article->save($this->connection);
        $article                           = new Ticket_1830_Article();
        $article->Translation['en']->title = 'Node5';
        $article->save($this->connection);

        $q = Doctrine_Core::getTable('Ticket_1830_Article')
            ->createQuery('a')
            ->select('a.*, t.*')
            ->leftJoin('a.Translation t')
            ->addWhere('a.id = ? OR a.id = ?', array(2, 3))
            ->orderBy('a.id DESC')
            ->limit(1);
        $results = $q->execute();
        $this->assertCount(1, $results);
        $this->assertEquals(3, $results[0]->id);

        $this->connection->setAttribute(Doctrine_Core::ATTR_USE_DQL_CALLBACKS, false);
    }
}

/**
 * @property Doctrine_Collection $Translation
 */
class Ticket_1830_Article extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('ticket_1830_article');
        $this->hasColumn('title', 'string', 255, array('type' => 'string', 'length' => '255'));

        $this->option('type', 'InnoDB');
        $this->option('collate', 'utf8_unicode_ci');
        $this->option('charset', 'utf8');
    }

    public function setUp()
    {
        $i18n0 = new Doctrine_Template_I18n(array('fields' => array(0 => 'title')));
        $this->actAs($i18n0);
    }
}
