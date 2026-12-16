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
 * Doctrine_Connection_MssqlTestCase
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
class Doctrine_Connection_MssqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mssql';

    public function testEqualityUsesLikeOnlyForUnboundedStrings(): void
    {
        $query = $this->query->select('f.id')->from('ForeignKeyTest f')
            ->where('f.name = ? AND f.content = ?');
        $sql = $query->getSqlQuery();
        self::assertIsString($sql);
        self::assertStringEndsWith(' WHERE ([f].[name] LIKE ? AND [f].[content] = ?)', $sql);
    }

    public function testInsertLooksUpTheIdentityForTheInsertedTable(): void
    {
        $conn = $this->getMockBuilder(Doctrine_Connection_Mssql::class)
            ->setConstructorArgs([$this->manager, $this->adapter])
            ->onlyMethods(['getServerVersion', 'fetchOne'])
            ->getMock();
        $conn->method('getServerVersion')->willReturn(['major' => 16]);
        $conn->expects(self::once())->method('fetchOne')->with("SELECT IDENT_CURRENT('[account]')")->willReturn(42);
        $account = $conn->getTable('Account')->create(['amount' => 12]);
        $conn->unitOfWork->insert($account);
        self::assertSame(42, (int) $account->get('id'));
    }

    public function testOrderByCastsOnlyUnboundedStrings(): void
    {
        $query = $this->query->select('f.id')->from('ForeignKeyTest f')
            ->orderBy('f.name DESC, f.content ASC');

        self::assertStringEndsWith(
            ' ORDER BY CAST([f].[name] AS varchar(8000)) DESC, [f].[content] ASC',
            $query->getSqlQuery(),
        );
    }

    public function testAlreadyExistsErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 2714, '']));

        $this->assertEquals(Doctrine_Core::ERR_ALREADY_EXISTS, $this->exc->getPortableCode());
    }

    public function testAlreadyExistsErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 1913, '']));

        $this->assertEquals(Doctrine_Core::ERR_ALREADY_EXISTS, $this->exc->getPortableCode());
    }

    public function testValueCountOnRowErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 110, '']));

        $this->assertEquals(Doctrine_Core::ERR_VALUE_COUNT_ON_ROW, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 155, '']));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testNoSuchFieldErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 207, '']));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHFIELD, $this->exc->getPortableCode());
    }

    public function testNoSuchTableErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 208, '']));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testNoSuchTableErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 3701, '']));

        $this->assertEquals(Doctrine_Core::ERR_NOSUCHTABLE, $this->exc->getPortableCode());
    }

    public function testSyntaxErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 170, '']));

        $this->assertEquals(Doctrine_Core::ERR_SYNTAX, $this->exc->getPortableCode());
    }

    public function testInvalidNumberErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 245, '']));

        $this->assertEquals(Doctrine_Core::ERR_INVALID_NUMBER, $this->exc->getPortableCode());
    }

    public function testNotNullConstraintErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 515, '']));

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT_NOT_NULL, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 547, '']));

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testConstraintErrorIsSupported2(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 2627, '']));

        $this->assertEquals(Doctrine_Core::ERR_CONSTRAINT, $this->exc->getPortableCode());
    }

    public function testDivZeroErrorIsSupported(): void
    {
        $this->assertTrue($this->exc->processErrorInfo([0, 8134, '']));

        $this->assertEquals(Doctrine_Core::ERR_DIVZERO, $this->exc->getPortableCode());
    }
}
