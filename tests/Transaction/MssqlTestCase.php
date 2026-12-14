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
 * Doctrine_Transaction_MssqlTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('transaction')]
class Doctrine_Transaction_MssqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mssql';
    protected const MODULE      = 'transaction';

    public function testSetIsolationThrowsExceptionOnUnknownIsolationMode(): void
    {
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->transaction->setIsolation('unknown');
    }
    public function testSetIsolationExecutesSql(): void
    {
        $this->transaction->setIsolation('READ UNCOMMITTED');
        $this->transaction->setIsolation('READ COMMITTED');
        $this->transaction->setIsolation('REPEATABLE READ');
        $this->transaction->setIsolation('SERIALIZABLE');

        $this->assertEquals('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE', $this->adapter->pop());
        $this->assertEquals('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ', $this->adapter->pop());
        $this->assertEquals('SET TRANSACTION ISOLATION LEVEL READ COMMITTED', $this->adapter->pop());
        $this->assertEquals('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED', $this->adapter->pop());
    }
    public function testSetIsolationSupportsSnapshotMode(): void
    {
        $this->transaction->setIsolation('SNAPSHOT');

        $this->assertEquals('SET TRANSACTION ISOLATION LEVEL SNAPSHOT', $this->adapter->pop());
    }
}
