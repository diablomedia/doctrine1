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

    /**
     * AGGREGATE FUNCTIONS
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->expr = new Doctrine_Expression_Mock();

    }

    public function testAvgReturnsValidSql(): void
    {
        $this->assertEquals('AVG(id)', $this->expr->avg('id'));
    }
    public function testCountReturnsValidSql(): void
    {
        $this->assertEquals('COUNT(id)', $this->expr->count('id'));
    }
    public function testMaxReturnsValidSql(): void
    {
        $this->assertEquals('MAX(id)', $this->expr->max('id'));
    }
    public function testMinReturnsValidSql(): void
    {
        $this->assertEquals('MIN(id)', $this->expr->min('id'));
    }
    public function testSumReturnsValidSql(): void
    {
        $this->assertEquals('SUM(id)', $this->expr->sum('id'));
    }

    public function testRegexpImplementedOnlyAtDriverLevel(): void
    {
        $this->expectException(Doctrine_Expression_Exception::class);
        $this->expr->regexp('[abc]');
    }
    public function testSoundexImplementedOnlyAtDriverLevel(): void
    {
        $this->expectException(Doctrine_Expression_Exception::class);
        $this->expr->soundex('arnold');
    }

    /**
     * TIME FUNCTIONS
     */
    public function testNowReturnsValidSql(): void
    {
        $this->assertEquals('NOW()', $this->expr->now());
    }

    /**
     * STRING FUNCTIONS
     */
    public function testUpperReturnsValidSql(): void
    {
        $this->assertEquals('UPPER(id)', $this->expr->upper('id', 3));
    }
    public function testLowerReturnsValidSql(): void
    {
        $this->assertEquals('LOWER(id)', $this->expr->lower('id'));
    }
    public function testLengthReturnsValidSql(): void
    {
        $this->assertEquals('LENGTH(id)', $this->expr->length('id'));
    }
    public function testLtrimReturnsValidSql(): void
    {
        $this->assertEquals('LTRIM(id)', $this->expr->ltrim('id'));
    }
    public function testLocateReturnsValidSql(): void
    {
        $this->assertEquals('LOCATE(id, 3)', $this->expr->locate('id', 3));
    }
    public function testConcatReturnsValidSql(): void
    {
        $this->assertEquals('CONCAT(id, type)', $this->expr->concat('id', 'type'));
    }
    public function testSubstringReturnsValidSql(): void
    {
        $this->assertEquals('SUBSTRING(id FROM 3)', $this->expr->substring('id', 3));

        $this->assertEquals('SUBSTRING(id FROM 3 FOR 2)', $this->expr->substring('id', 3, 2));
    }

    /**
     * MATH FUNCTIONS
     */
    public function testRoundReturnsValidSql(): void
    {
        $this->assertEquals('ROUND(2.3, 0)', $this->expr->round(2.3));

        $this->assertEquals('ROUND(2.3, 1)', $this->expr->round(2.3, 1));
    }
    public function testModReturnsValidSql(): void
    {
        $this->assertEquals('MOD(2, 3)', $this->expr->mod(2, 3));
    }
    public function testSubReturnsValidSql(): void
    {
        $this->assertEquals('(2 - 3)', $this->expr->sub(array(2, 3)));
    }
    public function testMulReturnsValidSql(): void
    {
        $this->assertEquals('(2 * 3)', $this->expr->mul(array(2, 3)));
    }
    public function testAddReturnsValidSql(): void
    {
        $this->assertEquals('(2 + 3)', $this->expr->add(array(2, 3)));
    }
    public function testDivReturnsValidSql(): void
    {
        $this->assertEquals('(2 / 3)', $this->expr->div(array(2, 3)));
    }

    /**
     * ASSERT OPERATORS
     */
    public function testEqReturnsValidSql(): void
    {
        $this->assertEquals('1 = 1', $this->expr->eq(1, 1));
    }
    public function testNeqReturnsValidSql(): void
    {
        $this->assertEquals('1 <> 2', $this->expr->neq(1, 2));
    }
    public function testGtReturnsValidSql(): void
    {
        $this->assertEquals('2 > 1', $this->expr->gt(2, 1));
    }
    public function testGteReturnsValidSql(): void
    {
        $this->assertEquals('1 >= 1', $this->expr->gte(1, 1));
    }
    public function testLtReturnsValidSql(): void
    {
        $this->assertEquals('1 < 2', $this->expr->lt(1, 2));
    }
    public function testLteReturnsValidSql(): void
    {
        $this->assertEquals('1 <= 1', $this->expr->lte(1, 1));
    }

    /**
     * WHERE OPERATORS
     */
    public function testNotReturnsValidSql(): void
    {
        $this->assertEquals('NOT(id)', $this->expr->not('id'));
    }
    public function testInReturnsValidSql(): void
    {
        $this->assertEquals('id IN (1, 2)', $this->expr->in('id', array(1, 2)));
    }
    public function testIsNullReturnsValidSql(): void
    {
        $this->assertEquals('type IS NULL', $this->expr->isNull('type'));
    }
    public function testIsNotNullReturnsValidSql(): void
    {
        $this->assertEquals('type IS NOT NULL', $this->expr->isNotNull('type'));
    }
    public function testBetweenReturnsValidSql(): void
    {
        $this->assertEquals('age BETWEEN 12 AND 14', $this->expr->between('age', 12, 14));
    }
}
