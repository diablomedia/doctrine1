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
 * Doctrine_Import_SqliteTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('import')]
class Doctrine_Import_SqliteTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';
    protected const MODULE      = 'import';

    public function testListSequencesExecutesSql(): void
    {
        $this->import->listSequences('table');

        $this->assertEquals("SELECT name FROM sqlite_master WHERE type='table' AND sql NOT NULL ORDER BY name", $this->adapter->pop());
    }
    public function testListTableColumnsExecutesSql(): void
    {
        $this->import->listTableColumns('table');

        $this->assertEquals('PRAGMA table_info(table)', $this->adapter->pop());
    }
    public function testListTableIndexesExecutesSql(): void
    {
        $this->import->listTableIndexes('table');

        $this->assertEquals('PRAGMA index_list(table)', $this->adapter->pop());
    }
    public function testListTablesExecutesSql(): void
    {
        $this->import->listTables();

        $q = "SELECT name FROM sqlite_master WHERE type = 'table' AND name != 'sqlite_sequence' UNION ALL SELECT name FROM sqlite_temp_master WHERE type = 'table' ORDER BY name";

        $this->assertEquals($q, $this->adapter->pop());
    }
}
