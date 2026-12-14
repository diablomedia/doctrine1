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
 * Doctrine_Sequence_MssqlTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('sequence')]
class Doctrine_Sequence_MssqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mssql';
    protected const MODULE      = 'sequence';

    public function testCurrIdExecutesSql(): void
    {
        $id = $this->sequence->currId('user');

        $this->assertEquals('DELETE FROM user_seq WHERE id < 0', $this->adapter->pop());

        $this->assertEquals('SELECT @@IDENTITY', $this->adapter->pop());
        $this->assertEquals('SELECT @@VERSION', $this->adapter->pop());
        $this->assertEquals('SET IDENTITY_INSERT user_seq OFF INSERT INTO user_seq DEFAULT VALUES', $this->adapter->pop());
        $this->assertEquals('SELECT COUNT(1) FROM user_seq', $this->adapter->pop());
    }
    public function testNextIdExecutesSql(): void
    {
        $id = $this->sequence->nextId('user');

        $this->assertEquals('DELETE FROM user_seq WHERE id < 0', $this->adapter->pop());

        $this->assertEquals('SELECT @@IDENTITY', $this->adapter->pop());
        $this->assertEquals('SELECT @@VERSION', $this->adapter->pop());
        $this->assertEquals('SET IDENTITY_INSERT user_seq OFF INSERT INTO user_seq DEFAULT VALUES', $this->adapter->pop());
        $this->assertEquals('SELECT COUNT(1) FROM user_seq', $this->adapter->pop());
    }
    public function testLastInsertIdCallsPdoLevelEquivalent(): void
    {
        $id = $this->sequence->lastInsertId('user');

        $this->assertEquals('SELECT @@IDENTITY', $this->adapter->pop());
    }
}
