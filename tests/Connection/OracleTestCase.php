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
 * Doctrine_Connection_OracleTestCase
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
class Doctrine_Connection_OracleTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Oracle';

    public function testNullPaginationValuesAreTreatedAsZero(): void
    {
        // Legacy callers can supply null explicitly to either pagination method (#523).
        $oracle = $this->conn;
        self::assertInstanceOf(Doctrine_Connection_Oracle::class, $oracle);
        $table = $oracle->getTable('User');
        self::assertSame($oracle->modifyLimitQuery('SELECT 1', 3, false), $oracle->modifyLimitQuery('SELECT 1', 3, null));
        self::assertSame('SELECT 1 FROM dual', $oracle->modifyLimitQuery('SELECT 1', null, null));
        self::assertSame(
            $oracle->modifyLimitSubquery($table, 'SELECT 1', 3, false),
            $oracle->modifyLimitSubquery($table, 'SELECT 1', 3, null),
        );
    }

    public function testNoSuchTableErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 942, '']);

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testSyntaxErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 900, '']);

        $this->assertEquals(Doctrine_Core::ERR_SYNTAX, $this->exc->getPortableCode());
    }

    public function testSyntaxErrorIsSupported2(): void
    {
        $this->exc->processErrorInfo([0, 921, '']);

        $this->assertEquals(Doctrine_Core::ERR_SYNTAX, $this->exc->getPortableCode());
    }

    public function testSyntaxErrorIsSupported3(): void
    {
        $this->exc->processErrorInfo([0, 923, '']);

        $this->assertEquals(Doctrine_Core::ERR_SYNTAX, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 904, '']);

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 1, '']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported2(): void
    {
        $this->exc->processErrorInfo([0, 2291, '']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported3(): void
    {
        $this->exc->processErrorInfo([0, 2449, '']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported4(): void
    {
        $this->exc->processErrorInfo([0, 2292, '']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testNoSuchTableErrorIsSupported4(): void
    {
        $this->exc->processErrorInfo([0, 2289, '']);

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testInvalidNumberErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 1722, '']);

        $this->assertEquals(Doctrine_Core::ERR_INVALID_NUMBER, $this->exc->getPortableCode());
    }

    public function testDivZeroErrorIsSupported1(): void
    {
        $this->exc->processErrorInfo([0, 1476, '']);

        $this->assertEquals(Doctrine_Core::ERR_DIVZERO, $this->exc->getPortableCode());
    }

    public function testNotFoundErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 1418, '']);

        $this->assertEquals(Doctrine_Core::ERR_NOT_FOUND, $this->exc->getPortableCode());
    }

    public function testNotNullConstraintErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 1400, '']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT_NOT_NULL, $this->exc->getPortableCode());
    }

    public function testNotNullConstraintErrorIsSupported2(): void
    {
        $this->exc->processErrorInfo([0, 1407, '']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT_NOT_NULL, $this->exc->getPortableCode());
    }

    public function testInvalidErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 1401, '']);

        $this->assertEquals(Doctrine_Core::ERR_INVALID, $this->exc->getPortableCode());
    }

    public function testAlreadyExistsErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 955, '']);

        $this->assertEquals(Doctrine_Core::ERR_ALREADY_EXISTS, $this->exc->getPortableCode());
    }

    public function testValueCountOnRowErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0, 913, '']);

        $this->assertEquals(Doctrine_Core::ERR_VALUE_COUNT_ON_ROW, $this->exc->getPortableCode());
    }
}
