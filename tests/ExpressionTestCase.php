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
 * Doctrine_ExpressionTestCase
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
class Doctrine_ExpressionTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity'];
        parent::prepareTables();
    }

    public function prepareData()
    {
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSavingWithAnExpression(): void
    {
        $e = new Doctrine_Expression("CONCAT('some', 'one')");
        $this->assertEquals("CONCAT('some', 'one')", $e->getSql());

        $u       = new User();
        $u->name = $e;
        $u->save();
        $u->refresh();
        $this->assertEquals('someone', $u->name);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testExpressionParserSupportsNumericalClauses(): void
    {
        $e = new Doctrine_Expression('1 + 2');
        $this->assertEquals('1 + 2', $e->getSql());
        $this->assertSame(3, $this->conn->fetchOne('SELECT ' . $e->getSql()));
    }

    public function testExpressionParserSupportsFunctionComposition(): void
    {
        $e = new Doctrine_Expression("SUBSTRING(CONCAT('some', 'one'), 0, 3)");
        $this->assertEquals("SUBSTR(CONCAT('some', 'one'), 0, 3)", $e->getSql());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNestedFunctionsReturnTheRequestedSubstring(): void
    {
        $expression = new Doctrine_Expression("SUBSTRING(CONCAT('some', 'one'), 5, 3)", $this->conn);
        $this->assertSame('one', $this->conn->fetchOne('SELECT ' . $expression->getSql()));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testExpressionParserSupportsParensInClauses(): void
    {
        $e = new Doctrine_Expression("CONCAT('(some)', '(one)')");
        $this->assertEquals("CONCAT('(some)', '(one)')", $e->getSql());
        $this->assertSame('(some)(one)', $this->conn->fetchOne('SELECT ' . $e->getSql()));
    }
}
