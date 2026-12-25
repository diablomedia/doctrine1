<?php

/*
 *  $Id$
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * 'AS IS' AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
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
 * Doctrine_SearchTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('search')]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class Doctrine_SearchTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['SearchTest', 'SearchTestIndex'];

        parent::prepareTables();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testBuildingOfSearchRecordDefinition(): void
    {
        $e = new SearchTest();

        $this->assertInstanceOf(Doctrine_Collection::class, $e->SearchTestIndex);

        $rel = $e->getTable()->getRelation('SearchTestIndex');

        $this->assertSame('id', $rel->getLocal());
        $this->assertSame('id', $rel->getForeign());
    }

    public function testGeneratedIndexDefinesItsCompositeKey(): void
    {
        $search = new Doctrine_Search([
            'table' => $this->conn->getTable('SearchTest'),
            'className' => 'GeneratedSearchIndex',
        ]);
        $search->buildTable();
        self::assertNull($search->setTableDefinition());
        self::assertSame(['keyword', 'field', 'position'], $search->getTable()->getIdentifier());
    }

    public function prepareData(): void
    {
        $e = new SearchTest();

        $e->title   = 'Once there was an ORM framework';
        $e->content = 'There are many ORM frameworks, but nevertheless we decided to create one.';

        $e->save();

        $e = new SearchTest();

        $e->title   = '007';
        $e->content = 'Awesome movie series';

        $e->save();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSavingEntriesUpdatesIndex(): void
    {
        $hits = $this->conn->getTable('SearchTest')->search('orm');
        $this->assertSame([1], array_column($hits, 'id'));
        $this->assertEquals(2, $hits[0]['relevance']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdatingAnEntryReplacesOldTermsAndKeepsOtherDocuments(): void
    {
        $table = $this->conn->getTable('SearchTest');
        $entry = $table->find(1);
        self::assertInstanceOf(SearchTest::class, $entry);
        $entry->title   = 'Updated title';
        $entry->content = 'Revised content';
        $entry->save();
        $this->conn->clear();

        $this->assertSame([], $table->search('orm'));
        $this->assertSame([1], array_column($table->search('revised'), 'id'));
        $this->assertSame([2], array_column($table->search('007'), 'id'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSearchOrdersDocumentsByTermFrequency(): void
    {
        $record          = new SearchTest();
        $record->title   = 'More ORM';
        $record->content = 'Database guide';
        $record->save();

        $hits = $record->getTable()->search('orm');
        $this->assertSame([1, 3], array_column($hits, 'id'));
        $this->assertEquals([2, 1], array_column($hits, 'relevance'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSearchPreservesTheOriginalQueryAndItsBoundParameters(): void
    {
        $table    = $this->conn->getTable('SearchTest');
        $query    = $table->createQuery('s')->where('s.title = ?', '007');
        $filtered = $table->search('orm', $query);

        $this->assertNotSame($query, $filtered);
        $this->assertSame([], $filtered->fetchArray());
        $this->assertSame(['007'], Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'title'));
        $this->assertSame(['007'], Doctrine_TestDatabase::resultColumn($table->search('movie', $query)->fetchArray(), 'title'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSearchFromTableObject(): void
    {
        $results = Doctrine_Core::getTable('SearchTest')->search('orm');
        $this->assertEquals(1, $results[0]['id']);
        $query = Doctrine_Query::create()
            ->from('SearchTest s');
        $query = Doctrine_Core::getTable('SearchTest')->search('orm', $query);
        $this->assertEquals('SELECT s.id AS s__id, s.title AS s__title, s.content AS s__content FROM search_test s WHERE (s.id IN (SELECT id FROM search_test_index WHERE keyword = ? GROUP BY id))', $query->getSqlQuery());
        $results = $query->fetchArray();
        $this->assertEquals(1, $results[0]['id']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQuerying(): void
    {
        $q = new Doctrine_Query();

        $q->select('t.title')
          ->from('SearchTest t')
          ->innerJoin('t.SearchTestIndex i')
          ->where('i.keyword = ?');

        $array = $q->execute(['orm'], Doctrine_Core::HYDRATE_ARRAY);

        $this->assertEquals('Once there was an ORM framework', $array[0]['title']);

        $q = new Doctrine_Query();

        $q->select('t.title')
          ->from('SearchTest t')
          ->innerJoin('t.SearchTestIndex i')
          ->where('i.keyword = ?');

        $array = $q->execute(['007'], Doctrine_Core::HYDRATE_ARRAY);

        $this->assertEquals('007', $array[0]['title']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUsingWordRange(): void
    {
        $q = new Doctrine_Query();

        $q->select('t.title, i.*')
          ->from('SearchTest t')
          ->innerJoin('t.SearchTestIndex i')
          ->where('i.keyword = ? OR i.keyword = ?');

        $array = $q->execute(['orm', 'framework'], Doctrine_Core::HYDRATE_ARRAY);

        $this->assertEquals('Once there was an ORM framework', $array[0]['title']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQueryingReturnsEmptyArrayForStopKeyword(): void
    {
        $q = new Doctrine_Query();

        $q->select('t.title')
          ->from('SearchTest t')
          ->innerJoin('t.SearchTestIndex i')
          ->where('i.keyword = ?');

        $array = $q->execute(['was'], Doctrine_Core::HYDRATE_ARRAY);

        $this->assertCount(0, $array);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQueryingReturnsEmptyArrayForUnknownKeyword(): void
    {
        $q = new Doctrine_Query();

        $q->select('t.title')
          ->from('SearchTest t')
          ->innerJoin('t.SearchTestIndex i')
          ->where('i.keyword = ?');

        $array = $q->execute(['someunknownword'], Doctrine_Core::HYDRATE_ARRAY);

        $this->assertCount(0, $array);
    }

    private function insertPendingEntry(): void
    {
        $e   = new SearchTest();
        $tpl = $e->getTable()->getTemplate('Doctrine_Template_Searchable');
        $tpl->getPlugin()->setOption('batchUpdates', true);

        $e->title   = 'Some searchable title';
        $e->content = 'Some searchable content';

        $e->save();
    }

    // MySQL requires a value for each column of the index's composite primary key.
    public function testUpdateIndexInsertsNullValuesForBatchUpdatedEntries(): void
    {
        $this->insertPendingEntry();

        $coll = Doctrine_Query::create()
                ->from('SearchTestIndex s')
                ->orderby('s.id DESC')
                ->limit(1)
                ->setHydrationMode(Doctrine_Core::HYDRATE_ARRAY)
                ->fetchOne();

        $this->assertEquals(3, $coll['id']);
        $this->assertNull($coll['keyword']);
        $this->assertNull($coll['field']);
        $this->assertNull($coll['position']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testBatchUpdatesUpdateAllPendingEntries(): void
    {
        // Rows imported directly have no index entries yet.
        $this->conn->exec("INSERT INTO search_test (title, content) VALUES ('Some searchable title', 'Some searchable content')");
        $e = new SearchTest();
        $e->batchUpdateIndex();

        $coll = Doctrine_Query::create()
                ->from('SearchTestIndex s')
                ->setHydrationMode(Doctrine_Core::HYDRATE_ARRAY)
                ->execute();
        self::assertIsArray($coll);

        $this->assertContains('searchable', array_column($coll, 'keyword'));
        $this->assertNotContains(null, array_column($coll, 'keyword'));
        $this->assertSame([3], array_column($e->getTable()->search('searchable'), 'id'));
        $e->batchUpdateIndex();
        $this->assertCount(count($coll), $this->conn->getTable('SearchTestIndex'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testLimitedBatchIndexingProcessesRemainingUnindexedDocuments(): void
    {
        foreach (['First', 'Second'] as $title) {
            $this->conn->exec('INSERT INTO search_test (title, content) VALUES (?, ?)', [$title, 'pending']);
        }
        $table = $this->conn->getTable('SearchTest');
        $this->assertSame([], $table->search('pending'));
        $table->batchUpdateIndex(1);
        $this->assertCount(1, $table->search('pending'));
        $table->batchUpdateIndex(1);
        $this->assertEqualsCanonicalizing([3, 4], array_column($table->search('pending'), 'id'));
        $this->assertSame([1], array_column($table->search('orm'), 'id'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testThrowExceptionIfInvalidTable(): void
    {
        try {
            $oQuery = new Doctrine_Search_Query(new Doctrine_Query());
            $this->fail('Should throw exception');
        } catch (Doctrine_Search_Exception $exception) {
            $this->assertEquals('Invalid argument type. Expected instance of Doctrine_Table.', $exception->getMessage());
        }
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testGenerateSearchQueryForWeightedSearch(): void
    {
        $oQuery = new Doctrine_Search_Query('SearchTest');
        $oQuery->query('^test');
        $this->assertEquals('SELECT SUM(sub_relevance) AS relevance, id FROM search_test WHERE keyword = ? GROUP BY id ORDER BY relevance DESC', $oQuery->getSqlQuery());
    }

    public function testStandardAnalyzerCanHandleAccentedCharactersGracefullyWorks(): void
    {
        $analyzer = new Doctrine_Search_Analyzer_Standard();

        $words = $analyzer->analyze('un éléphant ça trompe énormément', 'utf-8');
        $this->assertEquals('elephant', $words[1]);
        $this->assertEquals('ca', $words[2]);
        $this->assertEquals('enormement', $words[4]);
    }

    public function testUtf8AnalyzerWorks(): void
    {
        $analyzer = new Doctrine_Search_Analyzer_Utf8(['encoding' => 'utf-8']);

        $words = $analyzer->analyze('un Éléphant ça trompe énormément');
        $this->assertEquals('éléphant', $words[1]);
        $this->assertEquals('ça', $words[2]);
        $this->assertEquals('énormément', $words[4]);
    }

    public function testUtf8AnalyzerKnowsToHandleOtherEncodingsWorks(): void
    {
        $analyzer = new Doctrine_Search_Analyzer_Utf8();

        // convert our test string to iso8859-15
        $iso = iconv('UTF-8', 'ISO8859-15', 'un éléphant ça trompe énormément');

        $words = $analyzer->analyze($iso, 'ISO8859-15');
        $this->assertEquals('éléphant', $words[1]);
        $this->assertEquals('ça', $words[2]);
        $this->assertEquals('énormément', $words[4]);
    }
}
