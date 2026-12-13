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
 * Doctrine_Connection_MysqlTestCase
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
class Doctrine_Connection_MysqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mysql';

    public function testQuoteIdentifier(): void
    {
        $id = $this->connection->quoteIdentifier('identifier', false);
        $this->assertEquals('`identifier`', $id);
    }

    public function testNotLockedErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1100, '')));

        $this->assertEquals(Doctrine_Core::ERR_NOT_LOCKED, $this->exc->getPortableCode());
    }

    public function testNotFoundErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1091, '')));

        $this->assertEquals(Doctrine_Core::ERR_NOT_FOUND, $this->exc->getPortableCode());
    }

    public function testSyntaxErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1064, '')));

        $this->assertEquals(Doctrine_Core::ERR_SYNTAX, $this->exc->getPortableCode());
    }

    public function testNoSuchDbErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1049, '')));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHDB, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1054, '')));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testNoSuchTableErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1051, '')));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testNoSuchTableErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1146, '')));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1048, '')));

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1216, '')));

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported3(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1217, '')));

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testNoDbSelectedErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1046, '')));

        $this->assertEquals(Doctrine_Core::ERR_NODBSELECTED, $this->exc->getPortableCode());
    }

    public function testAccessViolationErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1142, '')));

        $this->assertEquals(Doctrine_Core::ERR_ACCESS_VIOLATION, $this->exc->getPortableCode());
    }

    public function testAccessViolationErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1044, '')));

        $this->assertEquals(Doctrine_Core::ERR_ACCESS_VIOLATION, $this->exc->getPortableCode());
    }

    public function testCannotDropErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1008, '')));

        $this->assertEquals(Doctrine_Core::ERR_CANNOT_DROP, $this->exc->getPortableCode());
    }

    public function testCannotCreateErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1004, '')));

        $this->assertEquals(Doctrine_Core::ERR_CANNOT_CREATE, $this->exc->getPortableCode());
    }

    public function testCannotCreateErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1005, '')));

        $this->assertEquals(Doctrine_Core::ERR_CANNOT_CREATE, $this->exc->getPortableCode());
    }

    public function testCannotCreateErrorIsSupported3(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1006, '')));

        $this->assertEquals(Doctrine_Core::ERR_CANNOT_CREATE, $this->exc->getPortableCode());
    }

    public function testAlreadyExistsErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1007, '')));

        $this->assertEquals(Doctrine_Core::ERR_ALREADY_EXISTS, $this->exc->getPortableCode());
    }

    public function testAlreadyExistsErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1022, '')));

        $this->assertEquals(Doctrine_Core::ERR_ALREADY_EXISTS, $this->exc->getPortableCode());
    }

    public function testAlreadyExistsErrorIsSupported3(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1050, '')));

        $this->assertEquals(Doctrine_Core::ERR_ALREADY_EXISTS, $this->exc->getPortableCode());
    }

    public function testAlreadyExistsErrorIsSupported4(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1061, '')));

        $this->assertEquals(Doctrine_Core::ERR_ALREADY_EXISTS, $this->exc->getPortableCode());
    }

    public function testAlreadyExistsErrorIsSupported5(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1062, '')));

        $this->assertEquals(Doctrine_Core::ERR_ALREADY_EXISTS, $this->exc->getPortableCode());
    }

    public function testValueCountOnRowErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo(array(0, 1136, '')));

        $this->assertEquals(Doctrine_Core::ERR_VALUE_COUNT_ON_ROW, $this->exc->getPortableCode());
    }
}
