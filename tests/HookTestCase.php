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
 * Doctrine_HookTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('behaviors')]
class Doctrine_HookTestCase extends Doctrine_UnitTestCase
{
    public function testWordLikeParserSupportsHyphens(): void
    {
        $parser = new Doctrine_Hook_WordLike();

        $parser->parse('u', 'name', "'some guy' OR zYne");

        $this->assertEquals('(u.name LIKE ? OR u.name LIKE ?)', $parser->getCondition());
        $this->assertEquals(array('%some guy%', '%zYne%'), $parser->getParams());
    }

    public function testHookOrderbyAcceptsArray(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['orderby'] = array('u.name ASC');

        $hook->hookOrderBy($a['orderby']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) ORDER BY e.name ASC', $hook->getQuery()->getSqlQuery());
    }

    public function testHookOrderbyAcceptsDescendingOrder(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['orderby'] = array('u.name DESC');

        $hook->hookOrderBy($a['orderby']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) ORDER BY e.name DESC', $hook->getQuery()->getSqlQuery());
    }

    public function testHookOrderbyDoesntAcceptUnknownColumn(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['orderby'] = array('u.unknown DESC');

        $hook->hookOrderBy($a['orderby']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $hook->getQuery()->getSqlQuery());
    }

    public function testHookOrderbyAcceptsMultipleParameters(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['orderby'] = array('u.name ASC', 'u.id DESC');

        $hook->hookOrderBy($a['orderby']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) ORDER BY e.name ASC, e.id DESC', $hook->getQuery()->getSqlQuery());

        $users = $hook->getQuery()->execute();
    }

    public function testHookWhereAcceptsArrays(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['where'] = array('u.name'      => 'Jack Daniels',
                            'u.loginname' => 'TheMan');

        $hook->hookWhere($a['where']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.name LIKE ? OR e.name LIKE ?) AND e.loginname LIKE ? AND (e.type = 0)', $hook->getQuery()->getSqlQuery());
        $this->assertEquals(array('%Jack%', '%Daniels%', '%TheMan%'), $hook->getQuery()->getFlattenedParams());
    }

    public function testHookWhereSupportsIntegerTypes(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['where'] = array('u.id' => 10000);

        $hook->hookWhere($a['where']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.id = ? AND (e.type = 0))', $hook->getQuery()->getSqlQuery());
        $this->assertEquals(array(10000), $hook->getQuery()->getFlattenedParams());
    }

    public function testHookWhereDoesntAcceptUnknownColumn(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['where'] = array('u.unknown' => 'Jack Daniels');

        $hook->hookWhere($a['where']);

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $hook->getQuery()->getSqlQuery());
    }

    public function testEqualParserUsesEqualOperator(): void
    {
        $parser = new Doctrine_Hook_Equal();

        $parser->parse('u', 'name', 'zYne');

        $this->assertEquals('u.name = ?', $parser->getCondition());
        $this->assertEquals(array('zYne'), $parser->getParams());
    }

    public function testWordLikeParserUsesLikeOperator(): void
    {
        $parser = new Doctrine_Hook_WordLike();

        $parser->parse('u', 'name', 'zYne');

        $this->assertEquals('u.name LIKE ?', $parser->getCondition());
        $this->assertEquals(array('%zYne%'), $parser->getParams());
    }

    public function testIntegerParserSupportsIntervals(): void
    {
        $parser = new Doctrine_Hook_Integer();

        $parser->parse('m', 'year', '1998-2000');

        $this->assertEquals('(m.year > ? AND m.year < ?)', $parser->getCondition());
        $this->assertEquals(array('1998', '2000'), $parser->getParams());
    }

    public function testIntegerParserSupportsEqualOperator(): void
    {
        $parser = new Doctrine_Hook_Integer();

        $parser->parse('m', 'year', '1998');

        $this->assertEquals('m.year = ?', $parser->getCondition());
        $this->assertEquals(array('1998'), $parser->getParams());
    }

    public function testIntegerParserSupportsNestingConditions(): void
    {
        $parser = new Doctrine_Hook_Integer();

        $parser->parse('m', 'year', '1998-2000 OR 2001');

        $this->assertEquals('((m.year > ? AND m.year < ?) OR m.year = ?)', $parser->getCondition());
        $this->assertEquals(array('1998', '2000', '2001'), $parser->getParams());
    }
}
