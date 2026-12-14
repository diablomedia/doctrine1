<?php
/*
 *  $Id: TokenizerTestCase.php 1181 2007-03-20 23:22:51Z gnat $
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
 * Doctrine_TokenizerTestCase
 * This class tests the functinality of Doctrine_Tokenizer component
 *
 * @package     Doctrine
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision: 1181 $
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
class Doctrine_TokenizerTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
    }

    public function testOrderAliasDoesNotStartAnOrderByClause(): void
    {
        $tokenizer = new Doctrine_Query_Tokenizer();
        $parts     = $tokenizer->tokenizeQuery('SELECT order.id FROM Purchase AS order WHERE order.id = ?');

        self::assertSame('Purchase AS order', trim($parts['FROM']));
    }

    public function testBracketTrimRemovesOnePairOfOuterBrackets(): void
    {
        $tokenizer = new Doctrine_Query_Tokenizer();

        self::assertSame('(a)', $tokenizer->bracketTrim('((a))'));
        self::assertSame('(a', $tokenizer->bracketTrim('(a'));
        self::assertSame('a)', $tokenizer->bracketTrim('a)'));
    }

    public function testSqlExplodeKeepsQuotedValuesAttachedToTheirExpression(): void
    {
        $tokenizer = new Doctrine_Query_Tokenizer();

        self::assertSame(
            array("u.name='Alice Smith'", 'OR', '(u.id = 2)'),
            $tokenizer->sqlExplode("u.name='Alice Smith' OR (u.id = 2)")
        );
    }

    public function testSqlExplode(): void
    {
        $tokenizer = new Doctrine_Query_Tokenizer();

        $str = 'word1 word2 word3';
        $a   = $tokenizer->sqlExplode($str);

        $this->assertEquals(array('word1', 'word2', 'word3'), $a);

        $str = 'word1 (word2 word3)';
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', '(word2 word3)'), $a);

        $str = "word1 'word2 word3'";
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', "'word2 word3'"), $a);

        $str = "word1 'word2 word3'";
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', "'word2 word3'"), $a);

        $str = 'word1 "word2 word3"';
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', '"word2 word3"'), $a);

        $str = 'word1 ((word2) word3)';
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', '((word2) word3)'), $a);

        $str = "word1 ( (word2) 'word3')";
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', "( (word2) 'word3')"), $a);

        $str = "word1 ( \"(word2) 'word3')";
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', "( \"(word2) 'word3')"), $a);

        $str = "word1 ( ''(word2) 'word3')";
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', "( ''(word2) 'word3')"), $a);

        $str = "word1 ( '()()'(word2) 'word3')";
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', "( '()()'(word2) 'word3')"), $a);

        $str = "word1 'word2)() word3'";
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', "'word2)() word3'"), $a);

        $str = 'word1 (word2() word3)';
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', '(word2() word3)'), $a);

        $str = 'word1 "word2)() word3"';
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('word1', '"word2)() word3"'), $a);

        $str = "something (subquery '')";
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('something', "(subquery '')"), $a);

        $str = 'something (( ))';
        $a   = $tokenizer->sqlExplode($str);
        $this->assertEquals(array('something', '(( ))'), $a);
    }

    public function testSqlExplode2(): void
    {
        $tokenizer = new Doctrine_Query_Tokenizer();
        $str       = 'rdbms (dbal OR database)';
        $a         = $tokenizer->sqlExplode($str, ' OR ');

        $this->assertEquals(array('rdbms (dbal OR database)'), $a);
    }

    public function testBracketExplode(): void
    {
        $tokenizer = new Doctrine_Query_Tokenizer();

        $str = 'foo.field AND bar.field';
        $a   = $tokenizer->bracketExplode($str, array(' \&\& ', ' AND '), '(', ')');
        $this->assertEquals(array('foo.field', 'bar.field'), $a);

        // delimiters should be case insensitive
        $str = 'foo.field and bar.field';
        $a   = $tokenizer->bracketExplode($str, array(' \&\& ', ' AND '), '(', ')');
        $this->assertEquals(array('foo.field', 'bar.field'), $a);

        // test the JOIN splitter as used in Doctrine_Query_From::parse()
        $str = 'foo.field join bar.field';
        $a   = $tokenizer->bracketExplode($str, 'JOIN');
        $this->assertEquals(array('foo.field', 'bar.field'), $a);

        // test that table names including the split string are unaffected
        $str = 'foojointable.field join bar.field';
        $a   = $tokenizer->bracketExplode($str, 'JOIN');
        $this->assertEquals(array('foojointable.field', 'bar.field'), $a);
    }

    public function testQuoteExplodedShouldQuoteArray(): void
    {
        $tokenizer = new Doctrine_Query_Tokenizer();
        $term      = $tokenizer->quoteExplode('test', array("'test'", 'test2'));
        $this->assertEquals('test', $term[0]);
    }
}
