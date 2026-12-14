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
 * Doctrine_Transaction_MysqlTestCase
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
class Doctrine_Transaction_MysqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mysql';
    protected const MODULE      = 'transaction';

    public function testCreateSavePointExecutesSql(): void
    {
        $this->transaction->beginTransaction('mypoint');

        $this->assertSame(array('BEGIN TRANSACTION', 'SAVEPOINT mypoint'), $this->adapter->getAll());
    }
    public function testReleaseSavePointExecutesSql(): void
    {
        $this->transaction->beginTransaction('mypoint');
        $this->transaction->commit('mypoint');

        $this->assertEquals('COMMIT', $this->adapter->pop());
        $this->assertEquals('RELEASE SAVEPOINT mypoint', $this->adapter->pop());
    }
    public function testRollbackSavePointExecutesSql(): void
    {
        $this->transaction->beginTransaction('mypoint');
        $this->transaction->rollback('mypoint');

        $this->assertEquals('ROLLBACK TO SAVEPOINT mypoint', $this->adapter->pop());
    }
    public function testGetIsolationExecutesSql(): void
    {
        $this->transaction->getIsolation();

        $this->assertEquals('SELECT @@tx_isolation', $this->adapter->pop());
    }
    public function testSetIsolationThrowsExceptionOnUnknownIsolationMode(): void
    {
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->transaction->setIsolation('unknown');
    }
    public function testSetIsolationExecutesSql(): void
    {
        $this->transaction->setIsolation('READ UNCOMMITTED');

        $this->assertEquals('SET SESSION TRANSACTION ISOLATION LEVEL READ UNCOMMITTED', $this->adapter->pop());
    }
}
