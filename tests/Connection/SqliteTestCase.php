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
 * Doctrine_Connection_SqliteTestCase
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
class Doctrine_Connection_SqliteTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';

    public function testLazyConnectionRegistersFunctionsOnlyOnFirstConnect(): void
    {
        $conn = $this->manager->openConnection(['sqlite::memory:'], 'lazy_sqlite', false);
        self::assertInstanceOf(Doctrine_Connection_Sqlite::class, $conn);
        self::assertNull($conn->connect());
        self::assertSame('ab', $conn->fetchOne("SELECT concat('a', 'b')"));
        self::assertFalse($conn->connect());
    }

    public function testNoSuchTableErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, 'no such table: test1']);

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testNoSuchIndexErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, 'no such index: test1']);

        $this->assertEquals(Doctrine_Core::ERR_NOT_FOUND, $this->exc->getPortableCode());
    }

    public function testUniquePrimaryKeyErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, 'PRIMARY KEY must be unique']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testIsNotUniqueErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, 'is not unique']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testColumnsNotUniqueErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, 'columns name, id are not unique']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testUniquenessConstraintErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, 'uniqueness constraint failed']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testNotNullConstraintErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, 'may not be NULL']);

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT_NOT_NULL, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, 'no such column: column1']);

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testColumnNotPresentInTablesErrorIsSupported2(): void
    {
        $this->exc->processErrorInfo([0,0, 'column not present in both tables']);

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testNearSyntaxErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, 'near "SELECT FROM": syntax error']);

        $this->assertEquals(Doctrine_Core::ERR_SYNTAX, $this->exc->getPortableCode());
    }

    public function testValueCountOnRowErrorIsSupported(): void
    {
        $this->exc->processErrorInfo([0,0, '3 values for 2 columns']);

        $this->assertEquals(Doctrine_Core::ERR_VALUE_COUNT_ON_ROW, $this->exc->getPortableCode());
    }
}
