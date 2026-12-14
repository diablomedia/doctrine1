<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_2298TestCase extends Doctrine_UnitTestCase
{
    public function testTokenizerIgnoresQuotes(): void
    {
        $q = Doctrine_Query::create()
            ->from('Address a')
            ->where("a.address = '(a) and c'");
        $this->assertEquals("SELECT a.id AS a__id, a.address AS a__address FROM address a WHERE (a.address = '(a) and c')", $q->getSqlQuery());

        $q = Doctrine_Query::create()
            ->from('Address a')
            ->where("a.address = ' or what'");
        $this->assertEquals("SELECT a.id AS a__id, a.address AS a__address FROM address a WHERE (a.address = ' or what')", $q->getSqlQuery());

        $q = Doctrine_Query::create()
            ->from('Address a')
            ->where("a.address = ' or      6spaces'");
        $this->assertEquals("SELECT a.id AS a__id, a.address AS a__address FROM address a WHERE (a.address = ' or      6spaces')", $q->getSqlQuery());
    }


    public function testEscapedQuotes(): void
    {
        $tokenizer  = new Doctrine_Query_Tokenizer();
        $delimiters = array(' ', '+', '-', '*', '/', '<', '>', '=', '>=', '<=', '&', '|');

        $res = $tokenizer->bracketExplode("'a string with AND in the middle'", ' AND ');
        $this->assertEquals(array("'a string with AND in the middle'"), $res);

        $res = $tokenizer->bracketExplode("'o\' AND string'", ' AND ');
        $this->assertEquals(array("'o\' AND string'"), $res);

        $res = $tokenizer->sqlExplode("('John O\'Connor (West) as name'+' ') + 'b'", $delimiters);
        $this->assertEquals(array("('John O\'Connor (West) as name'+' ')", '', '', "'b'"), $res);

        $res = $tokenizer->sqlExplode("'(Word) and' term", $delimiters);
        $this->assertEquals(array("'(Word) and'", 'term'), $res);
    }


    public function testAdditionalTokenizerFeatures(): void
    {
        // These tests all pass with the old tokenizer, they were developed wile
        // working on the patch
        $tokenizer  = new Doctrine_Query_Tokenizer();
        $delimiters = array(' ', '+', '-', '*', '/', '<', '>', '=', '>=', '<=', '&', '|');

        $res = $tokenizer->bracketExplode("(age < 20 AND age > 18) AND email LIKE 'John@example.com'", ' AND ', '(', ')');
        $this->assertEquals(array('(age < 20 AND age > 18)',"email LIKE 'John@example.com'"), $res);

        $res = $tokenizer->sqlExplode("sentence OR 'term'", ' OR ');
        $this->assertEquals(array('sentence', "'term'"), $res);

        $res = $tokenizer->clauseExplode("'a + b'+c", $delimiters);
        $this->assertEquals(array(array("'a + b'",'+'), array('c', '')), $res);

        $res = $tokenizer->quoteExplode('"a"."b"', ' ');
        $this->assertEquals(array('"a"."b"'), $res);
    }
}
