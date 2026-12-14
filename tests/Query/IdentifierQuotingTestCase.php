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
 * Doctrine_Query_IdentifierQuotingTestCase
 *
 * This test case is used for testing DQL API quotes all identifiers properly
 * if idenfitier quoting is turned on
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('query')]
class Doctrine_Query_IdentifierQuotingTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity', 'Phonenumber'];

        parent::prepareTables();
    }

    public function prepareData(): void
    {
        foreach (['Ada' => 2, 'Ben' => 1, 'Clara' => 0] as $name => $count) {
            $user = new User();
            $user->name = $name;
            for ($i = 0; $i < $count; ++$i) {
                $user->Phonenumber[]->phonenumber = $name . $i;
            }
            $user->save();
        }
        $this->conn->clear();

        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);
    }

    private function assertQuotedSql(string $expected, string $actual): void
    {
        $quotes = $this->conn->identifier_quoting;
        $expected = preg_replace('/"([^"]+)"/', $quotes['start'] . '$1' . $quotes['end'], $expected);
        $this->assertSame($expected, $actual);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQuerySupportsIdentifierQuoting(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.id, MAX(u.id), MIN(u.name) FROM User u');

        $this->assertQuotedSql('SELECT "e"."id" AS "e__id", MAX("e"."id") AS "e__0", MIN("e"."name") AS "e__1" FROM "entity" "e" WHERE ("e"."type" = 0)', $q->getSqlQuery());

        $rows = $q->groupBy('u.id')->orderBy('u.id')->execute([], Doctrine_Core::HYDRATE_NONE);
        $this->assertSame([[1, 1, 'Ada'], [2, 2, 'Ben'], [3, 3, 'Clara']], $rows);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQuerySupportsIdentifierQuotingInWherePart(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.name FROM User u WHERE u.id = 3');

        $this->assertQuotedSql('SELECT "e"."id" AS "e__id", "e"."name" AS "e__name" FROM "entity" "e" WHERE ("e"."id" = 3 AND ("e"."type" = 0))', $q->getSqlQuery());

        $this->assertSame([['id' => 3, 'name' => 'Clara']], $q->fetchArray());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testIdentifiersAreQuotedWithinFunctions(): void
    {
        $q = $this->query->select('u.name')->from('User u')->where('LOWER(u.name) = ?', 'ada');
        $this->assertStringContainsString('LOWER(' . $this->conn->quoteIdentifier('e.name') . ')', $q->getSqlQuery());
        $this->assertSame(['Ada'], array_column($q->fetchArray(), 'name'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQuerySupportsIdentifierQuotingWithJoins(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.name FROM User u LEFT JOIN u.Phonenumber p');

        $this->assertQuotedSql('SELECT "e"."id" AS "e__id", "e"."name" AS "e__name" FROM "entity" "e" LEFT JOIN "phonenumber" "p" ON "e"."id" = "p"."entity_id" WHERE ("e"."type" = 0)', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing(['Ada', 'Ben', 'Clara'], array_column($q->fetchArray(), 'name'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQuotedJoinLimitsUsersAndLoadsAllTheirPhoneNumbers(): void
    {
        $q = $this->query->from('User u INNER JOIN u.Phonenumber p')
            ->orderBy('u.id')->limit(1);

        $rows = $q->fetchArray();
        $this->assertSame(['Ada'], array_column($rows, 'name'));
        $this->assertEqualsCanonicalizing(['Ada0', 'Ada1'], array_column($rows[0]['Phonenumber'], 'phonenumber'));
    }

    public function testLimitSubqueryAlgorithmSupportsIdentifierQuoting(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.name FROM User u INNER JOIN u.Phonenumber p')->limit(5);

        $this->assertEquals('SELECT "e"."id" AS "e__id", "e"."name" AS "e__name" FROM "entity" "e" INNER JOIN "phonenumber" "p" ON "e"."id" = "p"."entity_id" WHERE "e"."id" IN (SELECT DISTINCT "e2"."id" FROM "entity" "e2" INNER JOIN "phonenumber" "p2" ON "e2"."id" = "p2"."entity_id" WHERE ("e2"."type" = 0) LIMIT 5) AND ("e"."type" = 0)', $q->getSqlQuery());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testCountQuerySupportsIdentifierQuoting(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.name FROM User u INNER JOIN u.Phonenumber p');

        $this->assertQuotedSql('SELECT COUNT(*) AS "num_results" FROM (SELECT "e"."id" FROM "entity" "e" INNER JOIN "phonenumber" "p" ON "e"."id" = "p"."entity_id" WHERE ("e"."type" = 0) GROUP BY "e"."id") "dctrn_count_query"', $q->getCountSqlQuery());
        $this->assertSame(2, $q->count());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQuotedUpdateWithNamedParametersBindsByName(): void
    {
        $query = $this->query->update('User u')->set('u.name', ':newName')->where('u.id = :userId');
        $this->assertNameUpdate($query, ['userId' => 2, 'newName' => 'Dana'], 'Dana');
    }

    private function assertNameUpdate(Doctrine_Query $query, array $params, string $expected): void
    {
        $this->assertSame(1, $query->execute($params));
        $this->assertSame(['Ada', $expected, 'Clara'], $this->conn->fetchColumn('SELECT name FROM entity ORDER BY id'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateQuerySupportsIdentifierQuoting(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('UPDATE User u SET u.name = ? WHERE u.id = ?');

        $this->assertQuotedSql('UPDATE "entity" SET "name" = ? WHERE ("id" = ? AND ("type" = 0))', $q->getSqlQuery());
        $this->assertNameUpdate($q, ["O'Neil", 2], "O'Neil");
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateQuerySupportsIdentifierQuoting2(): void
    {
        $q = new Doctrine_Query();

        $q->update('User')->set('name', '?', 'guilhermeblanco')->where('id = ?', 2);

        $this->assertQuotedSql('UPDATE "entity" SET "name" = ? WHERE ("id" = ? AND ("type" = 0))', $q->getSqlQuery());
        $this->assertNameUpdate($q, [], 'guilhermeblanco');
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateQuerySupportsIdentifierQuoting3(): void
    {
        $q = new Doctrine_Query();

        $q->update('User')->set('name', 'LOWER(name)')->where('id = ?');

        $this->assertQuotedSql('UPDATE "entity" SET "name" = LOWER("name") WHERE ("id" = ? AND ("type" = 0))', $q->getSqlQuery());
        $this->assertNameUpdate($q, [2], 'ben');
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateQuerySupportsIdentifierQuoting4(): void
    {
        $q = new Doctrine_Query();

        $q->update('User u')->set('u.name', 'LOWER(u.name)')->where('u.id = ?');

        $this->assertQuotedSql('UPDATE "entity" SET "name" = LOWER("name") WHERE ("id" = ? AND ("type" = 0))', $q->getSqlQuery());
        $this->assertNameUpdate($q, [2], 'ben');
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateQuerySupportsIdentifierQuoting5(): void
    {
        $q = new Doctrine_Query();

        $q->update('User u')->set('u.name', 'UPPER(LOWER(u.name))')->where('u.id = ?');

        $this->assertQuotedSql('UPDATE "entity" SET "name" = UPPER(LOWER("name")) WHERE ("id" = ? AND ("type" = 0))', $q->getSqlQuery());
        $this->assertNameUpdate($q, [2], 'BEN');
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateQuerySupportsIdentifierQuoting6(): void
    {
        $q = new Doctrine_Query();

        $q->update('User u')->set('u.name', 'UPPER(LOWER(u.id))')->where('u.id = ?');

        $this->assertQuotedSql('UPDATE "entity" SET "name" = UPPER(LOWER("id")) WHERE ("id" = ? AND ("type" = 0))', $q->getSqlQuery());
        $this->assertNameUpdate($q, [2], '2');
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateQuerySupportsIdentifierQuoting7(): void
    {
        $q = new Doctrine_Query();

        $q->update('User u')->set('u.name', 'CURRENT_TIMESTAMP')->where('u.id = ?');

        $this->assertQuotedSql('UPDATE "entity" SET "name" = CURRENT_TIMESTAMP WHERE ("id" = ? AND ("type" = 0))', $q->getSqlQuery());
        $this->assertSame(1, $q->execute([2]));
        $value = $this->conn->fetchOne('SELECT name FROM entity WHERE id = 2');
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateQuerySupportsIdentifierQuoting8(): void
    {
        $q = new Doctrine_Query();

        $q->update('User u')->set('u.id', 'u.id + 1')->where('u.name = ?');

        $this->assertQuotedSql('UPDATE "entity" SET "id" = "id" + 1 WHERE ("name" = ? AND ("type" = 0))', $q->getSqlQuery());

        $this->assertSame(1, $q->execute(['Clara']));
        $this->assertSame([1, 2, 4], $this->conn->fetchColumn('SELECT id FROM entity ORDER BY id'));
    }
}
