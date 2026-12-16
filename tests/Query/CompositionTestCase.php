<?php

declare(strict_types=1);

#[\PHPUnit\Framework\Attributes\Group('query')]
final class Doctrine_Query_CompositionTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Account', 'Email', 'Entity', 'Phonenumber'];
        parent::prepareTables();
    }

    public function prepareData(): void {}

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testAggregatePreservesClauseAndBindingOrder(): void
    {
        $query = $this->query->select('u.id')->addSelect('COUNT(p.id) AS total')
            ->from('User u')->leftJoin('u.Phonenumber p WITH p.phonenumber <> ?', 'private')
            ->where('u.id > ?', 10)->groupBy('u.id')->having('COUNT(p.id) > ?', 1)
            ->orderBy('total DESC')->addOrderBy('u.id ASC')->limit(5)->offset(2);

        self::assertSame(
            'SELECT u.id, COUNT(p.id) AS total FROM User u LEFT JOIN u.Phonenumber p WITH p.phonenumber <> ?'
            . ' WHERE u.id > ? GROUP BY u.id HAVING COUNT(p.id) > ? ORDER BY total DESC, u.id ASC LIMIT 5 OFFSET 2',
            $query->getDql(),
        );
        self::assertSame(['private', 10, 1], $query->getFlattenedParams());
        self::assertSame(['private', 10, 1, 7, 8, 9, 11, 12], $query->getCountQueryParams([[7, 8], 9, [11, 12]]));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpdateAndDeleteBindOnlyTheIntendedRows(): void
    {
        foreach ([10, 20, 30] as $amount) {
            $this->conn->getTable('Account')->create(['amount' => $amount])->save();
        }

        $update = $this->query->update('Account a')->set('a.amount', 'a.amount + ?', 5)
            ->where('a.amount >= ?', 20)->andWhere('a.amount < ?', 30);
        self::assertSame('UPDATE Account a SET a.amount = a.amount + ? WHERE a.amount >= ? AND a.amount < ?', $update->getDql());
        self::assertSame([5, 20, 30], $update->getFlattenedParams());
        self::assertSame(1, $update->execute());

        $delete = Doctrine_Query::create($this->conn)->delete('Account a')->where('a.amount = ?', 30);
        self::assertSame('DELETE FROM Account a WHERE a.amount = ?', $delete->getDql());
        self::assertSame(1, $delete->execute());
        self::assertSame([10, 25], $this->conn->fetchColumn('SELECT amount FROM account ORDER BY amount'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testQueryCacheUsesParameterShapeAndResultCacheUsesValues(): void
    {
        $query  = $this->query->select('a.amount')->from('Account a')->where('a.id IN (?)');
        $sqlKey = $query->calculateQueryCacheHash([[1, 2]]);
        self::assertSame($sqlKey, $query->calculateQueryCacheHash([[3, 4]]));
        self::assertNotSame($sqlKey, $query->calculateQueryCacheHash([[1]]));
        self::assertNotSame($query->calculateResultCacheHash([[1, 2]]), $query->calculateResultCacheHash([[3, 4]]));
        $query->orderBy('a.id');
        self::assertNotSame($sqlKey, $query->calculateQueryCacheHash([[1, 2]]));
    }

    public static function invalidQueries(): iterable
    {
        yield 'unknown column' => ['SELECT u.id FROM User u WHERE u.missing = 1', 'Unknown column missing'];
        yield 'unknown function' => ['SELECT INVALIDFUNC(u.id) FROM User u', 'Unknown function INVALIDFUNC.'];
        yield 'invalid index' => ['SELECT u.id FROM User u INDEXBY u.missing', "Couldn't use key mapping. Column missing does not exist."];
        yield 'missing root' => [
            'SELECT p.id FROM User u LEFT JOIN u.Phonenumber p',
            'The root class of the query (alias u)',
        ];
        yield 'missing intermediate entity' => [
            'SELECT u.id, e.address FROM User u LEFT JOIN u.Group g LEFT JOIN g.Email e',
            "The left side of the join between the aliases 'g' and 'e' must have at least the primary key field(s) selected.",
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidQueries')]
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testInvalidQueriesIdentifyTheOffendingFieldOrAlias(string $dql, string $message): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_EXPR);
        $this->expectException(Doctrine_Query_Exception::class);
        $this->expectExceptionMessage($message);
        $this->query->parseDqlQuery($dql)->getSqlQuery();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testIndependentSourcesUseSeparateAliases(): void
    {
        $query = $this->query->select('a.amount, p.phonenumber')->from('Account a, Phonenumber p')
            ->where('a.entity_id = p.entity_id');
        self::assertSame(
            'SELECT a.id AS a__id, a.amount AS a__amount, p.id AS p__id, p.phonenumber AS p__phonenumber'
            . ' FROM account a, phonenumber p WHERE (a.entity_id = p.entity_id)',
            $query->getSqlQuery(),
        );
    }

    public function testContainsFindsCaseInsensitiveMatchesAtTheStartOfDql(): void
    {
        $query = $this->query->select('a.amount')->from('Account a');
        self::assertTrue($query->contains('select'));
        self::assertTrue($query->contains('ACCOUNT'));
        self::assertFalse($query->contains('WHERE'));
    }

    public function testRemovingForUpdateResetsTheSqlFlagToFalse(): void
    {
        $query = $this->query->forUpdate();
        self::assertTrue($query->getSqlQueryPart('forUpdate'));
        $query->removeSqlQueryPart('forUpdate');
        self::assertFalse($query->getSqlQueryPart('forUpdate'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testRemovingPaginationDoesNotRemoveOrdering(): void
    {
        $query = $this->query->select('a.amount')->from('Account a')->orderBy('a.amount DESC')->limit(4)->offset(2);
        self::assertSame('SELECT a.id AS a__id, a.amount AS a__amount FROM account a ORDER BY a.amount DESC LIMIT 4 OFFSET 2', $query->getSqlQuery());
        foreach (['limit', 'offset', 'orderby'] as $name) {
            self::assertSame($query, $query->removeDqlQueryPart($name));
            self::assertSame($query, $query->removeSqlQueryPart($name));
            $empty = $name === 'orderby' ? [] : false;
            self::assertSame($empty, $query->getDqlPart($name));
            self::assertSame($empty, $query->getSqlQueryPart($name));
            if ($name === 'offset') {
                self::assertSame('SELECT a.amount FROM Account a ORDER BY a.amount DESC', $query->getDql());
            }
        }
        self::assertSame('SELECT a.amount FROM Account a', $query->getDql());
    }

    private function usersWithMatchingPhones(): Doctrine_Query
    {
        foreach (['Alice', 'Ben', 'Cara'] as $name) {
            $user       = new User();
            $user->name = $name;
            foreach (['111', '222', '999'] as $i => $number) {
                $user->Phonenumber[$i]->phonenumber = $number;
            }
            $user->save();
        }
        $this->conn->clear();

        return $this->query->select('u.name, p.phonenumber')->from('User u')
            ->innerJoin('u.Phonenumber p')->where('p.phonenumber <> ?', '999');
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testJoinedPaginationReturnsEachParentOnceWhenOrderedByParent(): void
    {
        $query = $this->usersWithMatchingPhones()->orderBy('u.name ASC')->limit(1);
        self::assertSame(3, $query->count());
        foreach (['Alice', 'Ben', 'Cara'] as $offset => $name) {
            $rows = $query->offset($offset)->fetchArray();
            self::assertCount(1, $rows);
            self::assertSame($name, $rows[0]['name']);
            self::assertEqualsCanonicalizing(['111', '222'], array_column($rows[0]['Phonenumber'], 'phonenumber'));
        }
        self::assertSame([], $query->offset(3)->fetchArray());
    }

    // MySQL currently counts distinct parent/child pairs when the child column is in ORDER BY.
    public function testJoinedPaginationLimitsParentsAndLoadsEveryMatchingChild(): void
    {
        $query = $this->usersWithMatchingPhones()->orderBy('u.name ASC, p.phonenumber DESC')->limit(1)->offset(1);
        self::assertSame(3, $query->count());
        $rows = $query->fetchArray();
        self::assertCount(1, $rows);
        self::assertSame('Ben', $rows[0]['name']);
        self::assertSame(['222', '111'], array_column($rows[0]['Phonenumber'], 'phonenumber'));
    }
}
