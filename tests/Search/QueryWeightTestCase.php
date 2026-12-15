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
 * Doctrine_Search_QueryWeightTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Search_QueryWeightTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'SearchTest';
        parent::prepareTables();
    }

    public function testQuerySupportsMultiWordOrOperatorSearchWithQuotes(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query("doctrine^2 OR 'dbal database'");

        $this->assertStringStartsWith('SELECT SUM(sub_relevance) AS relevance, id FROM search_test_index WHERE ', $q->getSqlQuery());
        $this->assertSame(substr_count($q->getSqlQuery(), '?'), count($q->getParams()));
        $this->assertStringEndsWith('GROUP BY id ORDER BY relevance DESC', $q->getSqlQuery());
    }

    public function testSearchSupportsMixingOfOperatorsParenthesisAndWeights(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query('(doctrine^2 OR orm) AND dbal');

        $this->assertStringStartsWith('SELECT SUM(sub_relevance) AS relevance, id FROM search_test_index WHERE ', $q->getSqlQuery());
        $this->assertSame(substr_count($q->getSqlQuery(), '?'), count($q->getParams()));
        $this->assertStringEndsWith('GROUP BY id ORDER BY relevance DESC', $q->getSqlQuery());
    }

    public function testQuerySupportsMultiWordAndOperatorSearchWithQuotesAndWeights(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query("doctrine^2 'dbal database'");

        $this->assertStringStartsWith('SELECT SUM(sub_relevance) AS relevance, id FROM search_test_index WHERE ', $q->getSqlQuery());
        $this->assertSame(substr_count($q->getSqlQuery(), '?'), count($q->getParams()));
        $this->assertStringEndsWith('GROUP BY id ORDER BY relevance DESC', $q->getSqlQuery());
    }

    public function testQuerySupportsMultiWordNegationOperatorSearchWithQuotesWeights(): void
    {
        $q = new Doctrine_Search_Query('SearchTestIndex');
        $q->query("doctrine^2 'dbal database' -rdbms");

        $this->assertStringStartsWith('SELECT SUM(sub_relevance) AS relevance, id FROM search_test_index WHERE ', $q->getSqlQuery());
        $this->assertSame(substr_count($q->getSqlQuery(), '?'), count($q->getParams()));
        $this->assertStringEndsWith('GROUP BY id ORDER BY relevance DESC', $q->getSqlQuery());
    }
}
