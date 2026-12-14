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
 * Doctrine_Search_QueryTestCase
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
class Doctrine_Search_QueryTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables()
    {
        $this->tables = array('SearchTest', 'SearchTestIndex');

        parent::prepareTables();
    }
    public function prepareData()
    {
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testInitData(): void
    {
        $e = new SearchTest();

        $e->title   = 'Once there was an ORM framework';
        $e->content = 'There are many ORM frameworks, but nevertheless we decided to create one.';

        $e->save();

        $e = new SearchTest();

        $e->title   = 'Doctrine development continues';
        $e->content = 'The development has been going well so far.';

        $e->save();
        $this->assertCount(2, $this->conn->query('FROM SearchTest'));
    }

    private function indexDocuments(): void
    {
        $documents = [
            1 => 'doctrine orm dbal',
            2 => 'rdbms advanced reference guide doctrine',
            3 => 'orm database',
            4 => 'orm dbal rdbms',
            5 => 'rdbms database',
            6 => 'advanced doctrine orm database',
            7 => 'dbal',
        ];
        foreach ($documents as $id => $title) {
            $record = new SearchTest();
            $record->id = $id;
            $record->title = $title;
            $record->content = '';
            $record->save();
        }
    }

    private function assertMatches(Doctrine_Search_Query $query, array $ids): void
    {
        $this->indexDocuments();
        $rows = $this->conn->fetchAll($query->getSqlQuery(), $query->getParams());
        $this->assertEqualsCanonicalizing($ids, array_column($rows, 'id'));
    }

    private function assertClauseMatches(string $clause, string $expectedSql, array $ids): void
    {
        $query = new Doctrine_Search_Query('SearchTestIndex');
        $where = $query->parseClause($clause);
        $this->assertSame($expectedSql, $where);

        $this->indexDocuments();
        $matches = $this->conn->fetchColumn('SELECT DISTINCT id FROM search_test_index WHERE ' . $where, $query->getParams());
        $this->assertEqualsCanonicalizing($ids, $matches);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsAndOperator(): void
    {
        $clause = 'doctrine AND orm';

        $sql = 'id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'AND id IN (SELECT id FROM search_test_index WHERE keyword = ?)';

        $this->assertClauseMatches($clause, $sql, [1, 6]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsMixingOfOperatorsAndParenthesis(): void
    {
        $clause = '((doctrine OR orm) AND dbal) OR database';

        $sql = '(id IN (SELECT id FROM search_test_index WHERE keyword = ? OR keyword = ?) AND id IN (SELECT id FROM search_test_index WHERE keyword = ?)) OR keyword = ?';

        $this->assertClauseMatches($clause, $sql, [1, 3, 4, 5, 6]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsMixingOfOperators3(): void
    {
        $clause = 'doctrine OR orm AND dbal';

        $sql = 'keyword = ? OR id IN (SELECT id FROM search_test_index WHERE keyword = ?) AND id IN (SELECT id FROM search_test_index WHERE keyword = ?)';

        $this->assertClauseMatches($clause, $sql, [1, 2, 4, 6]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsMixingOfOperators(): void
    {
        $clause = '(doctrine OR orm) AND dbal';

        $sql = 'id IN (SELECT id FROM search_test_index WHERE keyword = ? OR keyword = ?) AND id IN (SELECT id FROM search_test_index WHERE keyword = ?)';

        $this->assertClauseMatches($clause, $sql, [1, 4]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsMixingOfOperators2(): void
    {
        $clause = '(doctrine OR orm) dbal';

        $sql = 'id IN (SELECT id FROM search_test_index WHERE keyword = ? OR keyword = ?) AND id IN (SELECT id FROM search_test_index WHERE keyword = ?)';

        $this->assertClauseMatches($clause, $sql, [1, 4]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsMixingOfOperatorsAndDeeplyNestedParenthesis(): void
    {
        $clause = '(((doctrine OR orm) AND dbal) OR database) AND rdbms';

        $sql = '((id IN (SELECT id FROM search_test_index WHERE keyword = ? OR keyword = ?) AND id IN (SELECT id FROM search_test_index WHERE keyword = ?)) OR keyword = ?) AND id IN (SELECT id FROM search_test_index WHERE keyword = ?)';

        $this->assertClauseMatches($clause, $sql, [4, 5]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsMixingOfOperatorsAndParenthesis2(): void
    {
        $clause = 'rdbms (dbal OR database)';

        $sql = 'id IN (SELECT id FROM search_test_index WHERE keyword = ?) AND id IN (SELECT id FROM search_test_index WHERE keyword = ? OR keyword = ?)';

        $this->assertClauseMatches($clause, $sql, [4, 5]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsMixingOfOperatorsAndDeeplyNestedParenthesis2(): void
    {
        $clause = 'rdbms (((doctrine OR orm) AND dbal) OR database)';

        $sql = 'id IN (SELECT id FROM search_test_index WHERE keyword = ?) AND ((id IN (SELECT id FROM search_test_index WHERE keyword = ? OR keyword = ?) AND id IN (SELECT id FROM search_test_index WHERE keyword = ?)) OR keyword = ?)';

        $this->assertClauseMatches($clause, $sql, [4, 5]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsNegationOperator(): void
    {
        $clause = 'rdbms -doctrine';

        $sql = 'id IN (SELECT id FROM search_test_index WHERE keyword = ?) AND '
             . 'id NOT IN (SELECT id FROM search_test_index WHERE keyword = ?)';

        $this->assertClauseMatches($clause, $sql, [4, 5]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseOrOperator2(): void
    {
        $clause = 'rdbms doctrine OR database';

        $sql = 'id IN (SELECT id FROM search_test_index WHERE keyword = ?) AND '
             . 'id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'OR keyword = ?';

        $this->assertClauseMatches($clause, $sql, [2, 3, 5, 6]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testParseClauseSupportsNegationOperatorWithOrOperator(): void
    {
        $clause = 'rdbms -doctrine OR database';

        $sql = 'id IN (SELECT id FROM search_test_index WHERE keyword = ?) AND '
             . 'id NOT IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'OR keyword = ?';

        $this->assertClauseMatches($clause, $sql, [3, 4, 5, 6]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSearchSupportsAndOperator(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query('doctrine AND orm');

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index '
             . 'WHERE id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'AND id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals($sql, $q->getSqlQuery());
        $this->assertMatches($q, [1, 6]);
    }


    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSearchSupportsOrOperator(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query('doctrine OR orm');

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index '
             . 'WHERE keyword = ? OR keyword = ? '
             . 'GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals($sql, $q->getSqlQuery());
        $this->assertMatches($q, [1, 2, 3, 4, 6]);
    }


    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQuerySupportsSingleWordquery(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query('doctrine');

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index WHERE keyword = ? GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals(array('doctrine'), $q->getParams());
        $this->assertEquals($sql, $q->getSqlQuery());
        $this->assertMatches($q, [1, 2, 6]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSearchSupportsMixingOfOperators(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query('(doctrine OR orm) AND dbal');

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index '
             . 'WHERE id IN (SELECT id FROM search_test_index WHERE keyword = ? OR keyword = ?) '
             . 'AND id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals(array('doctrine', 'orm', 'dbal'), $q->getParams());
        $this->assertEquals($sql, $q->getSqlQuery());
        $this->assertMatches($q, [1, 4]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSearchSupportsSingleTermWithQuotes(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query("'doctrine orm'");

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index WHERE keyword = ? '
             . 'AND (position + 1) IN (SELECT position FROM search_test_index WHERE keyword = ?) '
             . 'GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals(array('doctrine', 'orm'), $q->getParams());
        $this->assertEquals($sql, $q->getSqlQuery());
        $this->assertMatches($q, [1, 6]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSearchSupportsSingleLongTermWithQuotes(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query("'doctrine orm dbal'");

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index WHERE keyword = ? '
             . 'AND (position + 1) IN (SELECT position FROM search_test_index WHERE keyword = ?) '
             . 'AND (position + 2) IN (SELECT position FROM search_test_index WHERE keyword = ?) '
             . 'GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals(array('doctrine', 'orm', 'dbal'), $q->getParams());
        $this->assertEquals($sql, $q->getSqlQuery());
        $this->assertMatches($q, [1]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQuerySupportsMultiWordquery(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query('doctrine orm');

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index '
             . 'WHERE id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'AND id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals($sql, $q->getSqlQuery());
        $this->assertMatches($q, [1, 6]);
    }

    // The parser currently binds a literal '?' to LIKE, so this checks SQL generation only.
    public function testQuerySupportsMultiWordSearchAndSingleLetterWildcards(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query('doct?ine orm');

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index '
             . 'WHERE id IN (SELECT id FROM search_test_index WHERE keyword LIKE ?) '
             . 'AND id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals(array('doct?ine', 'orm'), $q->getParams());
        $this->assertEquals($sql, $q->getSqlQuery());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQuerySupportsMultiWordSearchAndMultiLetterWildcards(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query('doc* orm');

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index '
             . 'WHERE id IN (SELECT id FROM search_test_index WHERE keyword LIKE ?) '
             . 'AND id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals(array('doc%', 'orm'), $q->getParams());
        $this->assertEquals($sql, $q->getSqlQuery());
        $this->assertMatches($q, [1, 6]);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSearchSupportsMultipleTermsWithQuotes(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query("doctrine 'orm database'");

        $sql = 'SELECT COUNT(keyword) AS relevance, id '
             . 'FROM search_test_index '
             . 'WHERE id IN (SELECT id FROM search_test_index WHERE keyword = ?) '
             . 'AND id IN (SELECT id FROM search_test_index WHERE keyword = ? '
             . 'AND (position + 1) IN (SELECT position FROM search_test_index WHERE keyword = ?)) '
             . 'GROUP BY id ORDER BY relevance DESC';

        $this->assertEquals(array('doctrine', 'orm', 'database'), $q->getParams());
        $this->assertEquals($sql, $q->getSqlQuery());
        $this->assertMatches($q, [6]);
    }

    public function testSearchReturnsFalseForEmptyStrings(): void
    {
        $q      = new Doctrine_Search_Query('SearchTestIndex');
        $result = $q->query(' ');

        $this->assertNull($result);
    }
}
