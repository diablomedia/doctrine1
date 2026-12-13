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
 * Doctrine_Connection_PgsqlTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('driver')]
class Doctrine_Connection_PgsqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Pgsql';

    public function testNoSuchTableErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'table test does not exist')));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testNoSuchTableErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'relation does not exist')));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testNoSuchTableErrorIsSupported3(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'sequence does not exist')));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testNoSuchTableErrorIsSupported4(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'class xx not found')));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testSyntaxErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'parser: parse error at or near')));

        $this->assertEquals(Doctrine_Core::ERR_SYNTAX, $this->exc->getPortableCode());
    }

    public function testSyntaxErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'syntax error at')));

        $this->assertEquals(Doctrine_Core::ERR_SYNTAX, $this->exc->getPortableCode());
    }

    public function testSyntaxErrorIsSupported3(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'column reference r.r is ambiguous')));

        $this->assertEquals(Doctrine_Core::ERR_SYNTAX, $this->exc->getPortableCode());
    }

    public function testInvalidNumberErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'pg_atoi: error in somewhere: can\'t parse ')));

        $this->assertEquals(Doctrine_Core::ERR_INVALID_NUMBER, $this->exc->getPortableCode());
    }

    public function testInvalidNumberErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'value unknown is out of range for type bigint')));

        $this->assertEquals(Doctrine_Core::ERR_INVALID_NUMBER, $this->exc->getPortableCode());
    }

    public function testInvalidNumberErrorIsSupported3(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'integer out of range')));

        $this->assertEquals(Doctrine_Core::ERR_INVALID_NUMBER, $this->exc->getPortableCode());
    }

    public function testInvalidNumberErrorIsSupported4(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 0, 'invalid input syntax for type integer')));

        $this->assertEquals(Doctrine_Core::ERR_INVALID_NUMBER, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'column name (of relation xx) does not exist'));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported2(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'attribute xx not found'));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported3(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'relation xx does not have attribute'));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported4(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'column xx specified in USING clause does not exist in left table'));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported5(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'column xx specified in USING clause does not exist in right table'));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testNotFoundErrorIsSupported(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'index xx does not exist/'));

        $this->assertEquals(Doctrine_Core::ERR_NOT_FOUND, $this->exc->getPortableCode());
    }

    public function testNotNullConstraintErrorIsSupported(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'violates not-null constraint'));

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT_NOT_NULL, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'referential integrity violation'));

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported2(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'violates xx constraint'));

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testInvalidErrorIsSupported(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'value too long for type character'));

        $this->assertEquals(Doctrine_Core::ERR_INVALID, $this->exc->getPortableCode());
    }

    public function testAlreadyExistsErrorIsSupported(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'relation xx already exists'));

        $this->assertEquals(Doctrine_Core::ERR_ALREADY_EXISTS, $this->exc->getPortableCode());
    }

    public function testDivZeroErrorIsSupported(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'division by zero'));

        $this->assertEquals(Doctrine_Core::ERR_DIVZERO, $this->exc->getPortableCode());
    }

    public function testDivZeroErrorIsSupported2(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'divide by zero'));

        $this->assertEquals(Doctrine_Core::ERR_DIVZERO, $this->exc->getPortableCode());
    }

    public function testAccessViolationErrorIsSupported(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'permission denied'));

        $this->assertEquals(Doctrine_Core::ERR_ACCESS_VIOLATION, $this->exc->getPortableCode());
    }

    public function testValueCountOnRowErrorIsSupported(): void
    {
        $this->exc->processErrorInfo(array(0, 0, 'more expressions than target columns'));

        $this->assertEquals(Doctrine_Core::ERR_VALUE_COUNT_ON_ROW, $this->exc->getPortableCode());
    }
}
