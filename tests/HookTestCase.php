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
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_HookTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity', 'Phonenumber'];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $users = [
            ['Ada', 'ada1'],
            ['Jack Daniels', 'TheMan'],
            ['Ada', 'ada2'],
            ['Jack Hill', 'hill'],
            ['some guy', 'guy'],
            ['zYne', 'zyne'],
            ['zYne Jr', 'junior'],
        ];
        foreach ($users as $offset => [$name, $login]) {
            $this->objTable->create([
                'name'      => $name,
                'loginname' => $login,
                'created'   => 1998 + $offset,
            ])->save();
        }
    }

    private function matchingIds(Doctrine_Hook_Parser $parser): array
    {
        $rows = $this->query->select('u.id')->from('User u')
            ->where($parser->getCondition(), $parser->getParams())
            ->orderBy('u.id')->fetchArray();
        self::assertIsArray($rows);

        return array_column($rows, 'id');
    }

    public function testWordLikeParserSupportsHyphens(): void
    {
        $parser = new Doctrine_Hook_WordLike();

        $parser->parse('u', 'name', "'some guy' OR zYne");

        $this->assertEquals('(u.name LIKE ? OR u.name LIKE ?)', $parser->getCondition());
        $this->assertEquals(['%some guy%', '%zYne%'], $parser->getParams());
        $this->assertSame([5, 6, 7], $this->matchingIds($parser));
    }

    public function testHookOrderbyAcceptsArray(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['orderby'] = ['u.name ASC'];

        $hook->hookOrderBy($a['orderby']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) ORDER BY e.name ASC', $hook->getQuery()->getSqlQuery());
        $this->assertSame(
            ['Ada', 'Ada', 'Jack Daniels', 'Jack Hill', 'some guy', 'zYne', 'zYne Jr'],
            Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'name'),
        );
    }

    public function testHookOrderbyAcceptsDescendingOrder(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['orderby'] = ['u.name DESC'];

        $hook->hookOrderBy($a['orderby']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) ORDER BY e.name DESC', $hook->getQuery()->getSqlQuery());
        $this->assertSame(
            ['zYne Jr', 'zYne', 'some guy', 'Jack Hill', 'Jack Daniels', 'Ada', 'Ada'],
            Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'name'),
        );
    }

    public function testHookOrderbyDoesntAcceptUnknownColumn(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['orderby'] = ['u.unknown DESC'];

        $hook->hookOrderBy($a['orderby']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $hook->getQuery()->getSqlQuery());
        $this->assertEqualsCanonicalizing(range(1, 7), Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testHookOrderbyAcceptsMultipleParameters(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['orderby'] = ['u.name ASC', 'u.id DESC'];

        $hook->hookOrderBy($a['orderby']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) ORDER BY e.name ASC, e.id DESC', $hook->getQuery()->getSqlQuery());

        $this->assertSame([3, 1, 2, 4, 5, 6, 7], Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testHookWhereAcceptsArrays(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['where'] = ['u.name'      => 'Jack Daniels',
            'u.loginname' => 'TheMan'];

        $hook->hookWhere($a['where']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.name LIKE ? OR e.name LIKE ?) AND e.loginname LIKE ? AND (e.type = 0)', $hook->getQuery()->getSqlQuery());
        $this->assertEquals(['%Jack%', '%Daniels%', '%TheMan%'], $hook->getQuery()->getFlattenedParams());
        $this->assertEqualsCanonicalizing([2], Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testHookWhereSupportsIntegerTypes(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['where'] = ['u.id' => 4];

        $hook->hookWhere($a['where']);
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.id = ? AND (e.type = 0))', $hook->getQuery()->getSqlQuery());
        $this->assertEquals([4], $hook->getQuery()->getFlattenedParams());
        $this->assertEqualsCanonicalizing([4], Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testHookWhereDoesntAcceptUnknownColumn(): void
    {
        $hook = new Doctrine_Hook('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $a['where'] = ['u.unknown' => 'Jack Daniels'];

        $hook->hookWhere($a['where']);

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0)', $hook->getQuery()->getSqlQuery());
        $this->assertEqualsCanonicalizing(range(1, 7), Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testEqualParserUsesEqualOperator(): void
    {
        $parser = new Doctrine_Hook_Equal();

        $parser->parse('u', 'name', 'zYne');

        $this->assertEquals('u.name = ?', $parser->getCondition());
        $this->assertEquals(['zYne'], $parser->getParams());
        $this->assertSame([6], $this->matchingIds($parser));
    }

    public function testWordLikeParserUsesLikeOperator(): void
    {
        $parser = new Doctrine_Hook_WordLike();

        $parser->parse('u', 'name', 'zYne');

        $this->assertEquals('u.name LIKE ?', $parser->getCondition());
        $this->assertEquals(['%zYne%'], $parser->getParams());
        $this->assertSame([6, 7], $this->matchingIds($parser));
    }

    public function testIntegerParserSupportsIntervals(): void
    {
        $parser = new Doctrine_Hook_Integer();

        $parser->parse('u', 'created', '1998-2000');

        $this->assertEquals('(u.created > ? AND u.created < ?)', $parser->getCondition());
        $this->assertEquals(['1998', '2000'], $parser->getParams());
        $this->assertSame([2], $this->matchingIds($parser));
    }

    public function testIntegerParserSupportsEqualOperator(): void
    {
        $parser = new Doctrine_Hook_Integer();

        $parser->parse('u', 'created', '1998');

        $this->assertEquals('u.created = ?', $parser->getCondition());
        $this->assertEquals(['1998'], $parser->getParams());
        $this->assertSame([1], $this->matchingIds($parser));
    }

    public function testIntegerParserSupportsNestingConditions(): void
    {
        $parser = new Doctrine_Hook_Integer();

        $parser->parse('u', 'created', '1998-2000 OR 2001');

        $this->assertEquals('((u.created > ? AND u.created < ?) OR u.created = ?)', $parser->getCondition());
        $this->assertEquals(['1998', '2000', '2001'], $parser->getParams());
        $this->assertSame([2, 4], $this->matchingIds($parser));
    }

    public function testLimitAndOffsetApplyAfterOrdering(): void
    {
        $hook = new Doctrine_Hook($this->query->from('User u'));
        $hook->hookOrderBy(['u.id DESC']);
        $hook->hookLimit('2');
        $hook->hookOffset('1');

        $this->assertSame([6, 5], Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testEmptyFiltersLeaveBoundConditionsIntact(): void
    {
        $query = $this->query->from('User u')->where('u.id = ?', 4);
        $hook  = new Doctrine_Hook($query);
        $hook->hookWhere(['u.name' => '', 'u.loginname' => '-']);

        $this->assertSame([4], $query->getFlattenedParams());
        $this->assertSame(['Jack Hill'], Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'name'));
    }

    public function testFieldParserOverridesTheStringParser(): void
    {
        $hook = new Doctrine_Hook('FROM User u');
        $hook->setFieldParser('u.name', Doctrine_Hook_Equal::class);
        $hook->hookWhere(['u.name' => 'zYne']);

        $this->assertSame(['zYne'], $hook->getQuery()->getFlattenedParams());
        $this->assertSame([6], Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testFieldParserLeavesOtherStringFieldsUnchanged(): void
    {
        $hook = new Doctrine_Hook('FROM User u');
        $hook->setFieldParser('u.name', new Doctrine_Hook_Equal());
        $hook->hookWhere(['u.name' => 'Jack Daniels', 'u.loginname' => 'Man']);

        $this->assertSame(['Jack Daniels', '%Man%'], $hook->getQuery()->getFlattenedParams());
        $this->assertSame([2], Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testSharedFieldParserDoesNotCarryParametersAcrossFields(): void
    {
        $hook   = new Doctrine_Hook('FROM User u');
        $parser = new Doctrine_Hook_WordLike();
        $hook->setTypeParser('string', Doctrine_Hook_Equal::class);
        $hook->setFieldParser('u.name', $parser);
        $hook->setFieldParser('u.loginname', $parser);
        $hook->hookWhere(['u.name' => 'Jack', 'u.loginname' => 'Man']);

        $this->assertSame(['%Jack%', '%Man%'], $hook->getQuery()->getFlattenedParams());
        $this->assertSame([2], Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testTypeParserStartsWithFreshParameters(): void
    {
        $parser = new Doctrine_Hook_WordLike();
        $parser->parse('u', 'name', 'Ada');

        $hook = new Doctrine_Hook('FROM User u');
        $hook->setTypeParser('string', $parser);
        $hook->hookWhere(['u.name' => 'Jack']);

        $this->assertSame(['%Jack%'], $hook->getQuery()->getFlattenedParams());
        $this->assertEqualsCanonicalizing([2, 4], Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }

    public function testOverriddenStringParserUsesExactMatches(): void
    {
        $hook = new Doctrine_Hook('FROM User u');
        $hook->setTypeParser('string', Doctrine_Hook_Equal::class);
        $hook->hookWhere(['u.name' => 'zYne']);

        $this->assertSame([6], Doctrine_TestDatabase::resultColumn($hook->getQuery()->fetchArray(), 'id'));
    }
}
