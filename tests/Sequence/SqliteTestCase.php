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
 * Doctrine_Sequence_SqliteTestCase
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
class Doctrine_Sequence_SqliteTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';
    protected const MODULE      = 'sequence';

    public function testCurrIdExecutesSql(): void
    {
        $this->adapter->forceLastInsertIdFail(false);

        $this->sequence->currId('user');

        $this->assertEquals('SELECT MAX(id) FROM user_seq', $this->adapter->pop());
    }
    public function testNextIdExecutesSql(): void
    {
        $id = $this->sequence->nextId('user');

        $this->assertEquals(1, $id);

        $this->assertEquals('DELETE FROM user_seq WHERE id < 1', $this->adapter->pop());
        $this->assertEquals('LAST_INSERT_ID()', $this->adapter->pop());
        $this->assertEquals('INSERT INTO user_seq (id) VALUES (NULL)', $this->adapter->pop());
    }
    public function testLastInsertIdCallsPdoLevelEquivalent(): void
    {
        $id = $this->sequence->lastInsertId('user');

        $this->assertEquals(1, $id);

        $this->assertEquals('LAST_INSERT_ID()', $this->adapter->pop());
    }
}
