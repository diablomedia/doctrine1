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
 * Doctrine_ImportTestCase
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
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_ImportTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array();
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->conn->export->createTable('import_test_user', array(
            'id'        => array('type' => 'integer', 'primary' => true, 'autoincrement' => true),
            'name'      => array('type' => 'string', 'length' => 64, 'notnull' => true),
            'score'     => array('type' => 'integer', 'default' => 0),
            'last_seen' => array('type' => 'timestamp'),
        ));
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testImport(): void
    {
        $path    = $this->fixtureDirectory() . '/models';
        $classes = $this->conn->import->importSchema($path, array($this->conn->getName()));

        $this->assertSame(array('ImportTestUser'), $classes);
        $this->assertFileExists($path . '/ImportTestUser.php');
        $this->assertFileExists($path . '/generated/BaseImportTestUser.php');

        require $path . '/generated/BaseImportTestUser.php';
        require $path . '/ImportTestUser.php';
        self::assertTrue(class_exists('ImportTestUser', false));
        $user       = new ImportTestUser();
        $user->name = "O'Neil";
        $user->save();
        $this->conn->clear();

        $loaded = $user->getTable()->find($user->id);
        $this->assertSame("O'Neil", $loaded->name);
        $this->assertSame(0, $loaded->score);
        $this->assertNull($loaded->last_seen);
    }

    public function testImportIgnoresConnectionsOutsideTheSelection(): void
    {
        $path = $this->fixtureDirectory() . '/models';
        $this->assertSame(array(), $this->conn->import->importSchema($path, array('other_connection')));
        $this->assertDirectoryDoesNotExist($path);
    }

    public function testColumnMetadataDistinguishesKeysDefaultsAndNullability(): void
    {
        $columns = $this->conn->import->listTableColumns('import_test_user');

        $this->assertSame(array('id', 'name', 'score', 'last_seen'), array_keys($columns));
        $this->assertTrue($columns['id']['primary']);
        $this->assertTrue($columns['id']['autoincrement']);
        $this->assertSame('integer', $columns['id']['type']);
        $this->assertTrue($columns['name']['notnull']);
        $this->assertFalse($columns['name']['primary']);
        $this->assertFalse($columns['score']['autoincrement']);
        $this->assertSame('timestamp', $columns['last_seen']['type']);
        $this->assertFalse($columns['last_seen']['notnull']);
        $this->assertNull($columns['last_seen']['default']);
        $this->assertSame('0', (string) $columns['score']['default']);
    }

    public static function columnTypes(): iterable
    {
        yield 'tiny integer' => array('TINYINT', 'integer');
        yield 'small integer' => array('SMALLINT', 'integer');
        yield 'medium integer' => array('MEDIUMINT', 'integer');
        yield 'large integer' => array('BIGINT', 'integer');
        yield 'exact decimal' => array('DECIMAL(10, 2)', 'decimal');
        yield 'floating point' => array('DOUBLE', 'float');
        yield 'date' => array('DATE', 'date');
        yield 'time' => array('TIME', 'time');
        yield 'date and time' => array('DATETIME', 'timestamp');
        yield 'calendar year' => array('YEAR', 'integer');
        yield 'tiny binary data' => array('TINYBLOB', 'blob');
        yield 'binary data' => array('BLOB', 'blob');
        yield 'medium binary data' => array('MEDIUMBLOB', 'blob');
        yield 'large binary data' => array('LONGBLOB', 'blob');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('columnTypes')]
    public function testImportMapsNativeColumnTypes(string $native, string $portable): void
    {
        $this->conn->exec("CREATE TABLE import_types (amount $native NOT NULL)");
        $columns = $this->conn->import->listTableColumns('import_types');

        $this->assertSame('amount', $columns['amount']['name']);
        $this->assertSame($portable, $columns['amount']['type']);
        $this->assertTrue($columns['amount']['notnull']);
        $this->assertFalse($columns['amount']['primary']);
    }
}
