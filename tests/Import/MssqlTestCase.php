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
 * Doctrine_Import_MssqlTestCase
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
class Doctrine_Import_MssqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mssql';
    protected const MODULE      = 'import';

    public function testListSequencesExecutesSql(): void
    {
        $this->import->listSequences('table');

        $this->assertEquals("SELECT name FROM sysobjects WHERE xtype = 'U'", $this->adapter->pop());
    }
    public function testImportedColumnsDistinguishIdentityAndNullability(): void
    {
        $conn = $this->getMockBuilder(Doctrine_Connection_Mssql::class)
            ->setConstructorArgs([$this->manager, $this->adapter])
            ->onlyMethods(['fetchAssoc'])
            ->getMock();
        $conn->method('fetchAssoc')->willReturn(
            [['COLUMN_NAME' => 'id']],
            [
                ['COLUMN_NAME' => 'id', 'TYPE_NAME' => 'int Identity', 'IS_NULLABLE' => 'NO', 'COLUMN_DEF' => null],
                ['COLUMN_NAME' => 'owner', 'TYPE_NAME' => 'int', 'IS_NULLABLE' => ' no ', 'COLUMN_DEF' => null],
                ['COLUMN_NAME' => 'parent', 'TYPE_NAME' => 'int', 'IS_NULLABLE' => 'YES', 'COLUMN_DEF' => null],
            ],
        );

        $columns = (new Doctrine_Import_Mssql($conn))->listTableColumns('items');
        self::assertTrue($columns['id']['autoincrement']);
        self::assertTrue($columns['id']['primary']);
        self::assertFalse($columns['owner']['autoincrement']);
        self::assertTrue($columns['owner']['notnull']);
        self::assertFalse($columns['parent']['notnull']);
    }

    public function testListTableColumnsExecutesSql(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
        $this->import->listTableColumns('table');

        $this->assertEquals('EXEC sp_columns @table_name = table', $this->adapter->pop());
    }
    public function testListTablesExecutesSql(): void
    {
        $this->import->listTables();

        $this->assertEquals("SELECT name FROM sysobjects WHERE type = 'U' AND name <> 'dtproperties' AND name <> 'sysdiagrams' ORDER BY name", $this->adapter->pop());
    }
    public function testListTriggersExecutesSql(): void
    {
        $this->import->listTriggers();

        $this->assertEquals("SELECT name FROM sysobjects WHERE xtype = 'TR'", $this->adapter->pop());
    }
    public function testListTableTriggersExecutesSql(): void
    {
        $this->import->listTableTriggers('table');

        $this->assertEquals("SELECT name FROM sysobjects WHERE xtype = 'TR' AND object_name(parent_obj) = 'table'", $this->adapter->pop());
    }
    public function testListViewsExecutesSql(): void
    {
        $this->import->listViews();

        $this->assertEquals("SELECT name FROM sysobjects WHERE xtype = 'V'", $this->adapter->pop());
    }
}
