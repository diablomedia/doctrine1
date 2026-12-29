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
 * Doctrine_Expression_DriverTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('expression')]
class Doctrine_Expression_DriverTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity'];
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->expr = $this->conn->expression;
        foreach ([null, 11, 12, 14, 15] as $created) {
            $this->objTable->create(['name' => 'Ada', 'created' => $created])->save();
        }
    }

    private function assertMatchingIds(array $expected, string $condition): void
    {
        $this->assertSame($expected, $this->conn->fetchColumn("SELECT id FROM entity WHERE $condition ORDER BY id"));
    }

    private function assertValue(mixed $expected, string $expression, array $params = []): void
    {
        $value = $this->conn->fetchOne('SELECT ' . $expression, $params);
        if (is_string($expected)) {
            $this->assertSame($expected, $value);
        } else {
            // PDO can return decimal results as strings.
            $this->assertEquals($expected, $value);
        }
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testAvgReturnsValidSql(): void
    {
        $this->assertEquals('AVG(id)', $this->expr->avg('id'));
        $this->assertEquals(13, $this->conn->fetchOne('SELECT ' . $this->expr->avg('created') . ' FROM entity'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testCountReturnsValidSql(): void
    {
        $this->assertEquals('COUNT(id)', $this->expr->count('id'));
        $this->assertEquals(4, $this->conn->fetchOne('SELECT ' . $this->expr->count('created') . ' FROM entity'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testMaxReturnsValidSql(): void
    {
        $this->assertEquals('MAX(id)', $this->expr->max('id'));
        $this->assertEquals(15, $this->conn->fetchOne('SELECT ' . $this->expr->max('created') . ' FROM entity'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testMinReturnsValidSql(): void
    {
        $this->assertEquals('MIN(id)', $this->expr->min('id'));
        $this->assertEquals(11, $this->conn->fetchOne('SELECT ' . $this->expr->min('created') . ' FROM entity'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSumReturnsValidSql(): void
    {
        $this->assertEquals('SUM(id)', $this->expr->sum('id'));
        $this->assertEquals(52, $this->conn->fetchOne('SELECT ' . $this->expr->sum('created') . ' FROM entity'));
    }

    public function testRegexpImplementedOnlyAtDriverLevel(): void
    {
        $this->expectException(Doctrine_Expression_Exception::class);
        (new Doctrine_Expression_Mock())->regexp();
    }

    public function testSoundexImplementedOnlyAtDriverLevel(): void
    {
        $this->expectException(Doctrine_Expression_Exception::class);
        (new Doctrine_Expression_Mock())->soundex('arnold');
    }

    /**
     * TIME FUNCTIONS
     */
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNowReturnsValidSql(): void
    {
        $this->assertEquals('NOW()', (new Doctrine_Expression_Mock())->now());
        $value = $this->conn->fetchOne('SELECT ' . $this->expr->now());
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value);
    }

    /**
     * STRING FUNCTIONS
     */
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUpperReturnsValidSql(): void
    {
        $this->assertEquals('UPPER(id)', $this->expr->upper('id'));
        $this->assertValue('ADA', $this->expr->upper('?'), ['Ada']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testLowerReturnsValidSql(): void
    {
        $this->assertEquals('LOWER(id)', $this->expr->lower('id'));
        $this->assertValue('ada', $this->expr->lower('?'), ['Ada']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testLengthReturnsValidSql(): void
    {
        $this->assertEquals('LENGTH(id)', $this->expr->length('id'));
        $this->assertValue(4, $this->expr->length('?'), ['Ada ']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testLtrimReturnsValidSql(): void
    {
        $this->assertEquals('LTRIM(id)', $this->expr->ltrim('id'));
        $this->assertValue('Ada ', $this->expr->ltrim('?'), ['  Ada ']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testTrimAndRtrimHandleLeadingSpacesDifferently(): void
    {
        $this->assertValue('Ada', $this->expr->trim('?'), ['  Ada ']);
        $this->assertValue('  Ada', $this->expr->rtrim('?'), ['  Ada ']);
    }

    // SQLite does not register LOCATE on the connection.
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testLocateReturnsValidSql(): void
    {
        $this->assertEquals('LOCATE(id, 3)', $this->expr->locate('id', 3));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testConcatReturnsValidSql(): void
    {
        $this->assertEquals('CONCAT(id, type)', $this->expr->concat('id', 'type'));
        $this->assertValue('Ada Lovelace', $this->expr->concat('?', '?', '?'), ['Ada', ' ', 'Lovelace']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSubstringReturnsValidSql(): void
    {
        $mock = new Doctrine_Expression_Mock();
        $this->assertEquals('SUBSTRING(id FROM 3)', $mock->substring('id', 3));
        $this->assertEquals('SUBSTRING(id FROM 3 FOR 2)', $mock->substring('id', 3, 2));
        $this->assertValue('ctrine', $this->expr->substring("'Doctrine'", 3));
        $this->assertValue('ct', $this->expr->substring("'Doctrine'", 3, 2));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSubstringCountsCharactersInBoundUnicodeText(): void
    {
        $this->assertValue('é🐬', $this->expr->substring('?', 2, 2), ['Aé🐬Z']);
        $this->assertValue('🐬Z', $this->expr->substring('?', -2, 2), ['Aé🐬Z']);
        $this->assertValue('', $this->expr->substring('?', 5, 2), ['Aé🐬Z']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testCoalescePreservesZeroAndEmptyStrings(): void
    {
        $this->assertValue('', $this->expr->coalesce('NULL', '?', '?'), ['', 'fallback']);
        $this->assertSame(0, $this->conn->fetchOne('SELECT ' . $this->expr->coalesce('NULL', '0', '42')));
        $this->assertNull($this->conn->fetchOne('SELECT ' . $this->expr->coalesce('NULL', 'NULL')));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testCoalesceSuppliesFallbackOnlyForMissingColumnValues(): void
    {
        $value = $this->expr->coalesce('created', '11');
        $this->assertMatchingIds([1, 2], $this->expr->eq($value, '11'));
        $this->assertMatchingIds([3, 4, 5], $this->expr->gt($value, '11'));
    }

    /**
     * MATH FUNCTIONS
     */
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testRoundReturnsValidSql(): void
    {
        $this->assertEquals('ROUND(2.3, 0)', $this->expr->round(2.3));

        $this->assertEquals('ROUND(2.3, 1)', $this->expr->round(2.3, 1));
        $this->assertValue(2, $this->expr->round(2.34));
        $this->assertValue(2.3, $this->expr->round(2.34, 1));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testModReturnsValidSql(): void
    {
        $this->assertEquals('MOD(2, 3)', $this->expr->mod(2, 3));
        $this->assertValue(2, $this->expr->mod(17, 5));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testModPreservesFractionalOperandsAndDividendSign(): void
    {
        $this->assertValue(1.5, $this->expr->mod('7.5', '3'));
        $this->assertValue(-1.5, $this->expr->mod('-7.5', '3'));
        $this->assertValue(0.25, $this->expr->mod('7', '-2.25'));
        $this->assertValue(0.125, $this->expr->mod('?', '?'), ['0.375', '0.25']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testModReturnsNullForZeroDivisorsOrNullOperands(): void
    {
        $this->assertNull($this->conn->fetchOne('SELECT ' . $this->expr->mod('7', '0')));
        $this->assertNull($this->conn->fetchOne('SELECT ' . $this->expr->mod('7', '?'), ['0.0']));
        $this->assertNull($this->conn->fetchOne('SELECT ' . $this->expr->mod('7', '?'), ['-0.0']));
        $this->assertNull($this->conn->fetchOne('SELECT ' . $this->expr->mod('NULL', '3')));
        $this->assertNull($this->conn->fetchOne('SELECT ' . $this->expr->mod('7', 'NULL')));
    }

    public function testModKeepsIntegerPrecisionInSqlite(): void
    {
        $this->assertSame(2, $this->conn->fetchOne('SELECT ' . $this->expr->mod('17', '5')));

        $sql = 'SELECT ' . $this->expr->mod('?', '?');
        $this->assertSame(1, $this->conn->fetchOne($sql, [(string) PHP_INT_MAX, '2']));
        $this->assertSame(1, $this->conn->fetchOne($sql, [(string) PHP_INT_MAX, '2.0']));
        $this->assertSame(-1, $this->conn->fetchOne($sql, [(string) -PHP_INT_MAX, '2e0']));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSubReturnsValidSql(): void
    {
        $this->assertEquals('(2 - 3)', $this->expr->sub([2, 3]));
        $this->assertValue(5, $this->expr->sub([12, 4, 3]));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testMulReturnsValidSql(): void
    {
        $this->assertEquals('(2 * 3)', $this->expr->mul([2, 3]));
        $this->assertValue(24, $this->expr->mul([2, 3, 4]));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testAddReturnsValidSql(): void
    {
        $this->assertSame(2, $this->expr->add([2]));
        $this->assertSame('007', $this->expr->add(['007']));
        $this->assertEquals('(2 + 3)', $this->expr->add([2, 3]));
        $this->assertValue(9, $this->expr->add([2, 3, 4]));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testDivReturnsValidSql(): void
    {
        $this->assertEquals('(2 / 3)', $this->expr->div([2, 3]));
        $this->assertValue(4, $this->expr->div([24, 3, 2]));
    }

    /**
     * ASSERT OPERATORS
     */
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testEqReturnsValidSql(): void
    {
        $this->assertEquals('1 = 1', $this->expr->eq(1, 1));
        $this->assertMatchingIds([3], $this->expr->eq('created', 12));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNeqReturnsValidSql(): void
    {
        $this->assertEquals('1 <> 2', $this->expr->neq(1, 2));
        $this->assertMatchingIds([2, 4, 5], $this->expr->neq('created', 12));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testGtReturnsValidSql(): void
    {
        $this->assertEquals('2 > 1', $this->expr->gt(2, 1));
        $this->assertMatchingIds([4, 5], $this->expr->gt('created', 12));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testGteReturnsValidSql(): void
    {
        $this->assertEquals('1 >= 1', $this->expr->gte(1, 1));
        $this->assertMatchingIds([3, 4, 5], $this->expr->gte('created', 12));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testLtReturnsValidSql(): void
    {
        $this->assertEquals('1 < 2', $this->expr->lt(1, 2));
        $this->assertMatchingIds([2], $this->expr->lt('created', 12));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testLteReturnsValidSql(): void
    {
        $this->assertEquals('1 <= 1', $this->expr->lte(1, 1));
        $this->assertMatchingIds([2, 3], $this->expr->lte('created', 12));
    }

    /**
     * WHERE OPERATORS
     */
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNotReturnsValidSql(): void
    {
        $this->assertEquals('NOT(id)', $this->expr->not('id'));
        $this->assertMatchingIds([2, 4, 5], $this->expr->not($this->expr->eq('created', 12)));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testInReturnsValidSql(): void
    {
        $this->assertEquals('id IN (1, 2)', $this->expr->in('id', [1, 2]));
        $this->assertMatchingIds([2, 4], $this->expr->in('created', [11, 14]));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testIsNullReturnsValidSql(): void
    {
        $this->assertEquals('type IS NULL', $this->expr->isNull('type'));
        $this->assertMatchingIds([1], $this->expr->isNull('created'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testIsNotNullReturnsValidSql(): void
    {
        $this->assertEquals('type IS NOT NULL', $this->expr->isNotNull('type'));
        $this->assertMatchingIds([2, 3, 4, 5], $this->expr->isNotNull('created'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testBetweenReturnsValidSql(): void
    {
        $this->assertEquals('age BETWEEN 12 AND 14', $this->expr->between('age', 12, 14));
        $this->assertMatchingIds([3, 4], $this->expr->between('created', 12, 14));
    }

    public function testSingleOperandBehavesLikeAListOfOne(): void
    {
        $this->assertMatchingIds([2], $this->expr->in('created', '11'));
    }
}
