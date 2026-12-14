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
 * Doctrine_Export_Mysql_TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('export')]
class Doctrine_Export_PgsqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Pgsql';
    protected const MODULE      = 'export';

    public function testCreateDatabaseExecutesSql(): void
    {
        $this->export->createDatabase('db');
        $this->assertEquals('CREATE DATABASE db', $this->adapter->pop());
    }
    public function testDropDatabaseExecutesSql(): void
    {
        $this->export->dropDatabase('db');

        $this->assertEquals('DROP DATABASE db', $this->adapter->pop());
    }
    public function testCreateTableSupportsAutoincPks(): void
    {
        $name = 'mytable';

        $fields  = array('id' => array('type' => 'integer', 'unsigned' => 1, 'autoincrement' => true));
        $options = array('primary' => array('id'));

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id SERIAL, PRIMARY KEY(id))', $this->adapter->pop());
    }
    public function testQuoteAutoincPks(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $name = 'mytable';

        $fields  = array('id' => array('type' => 'integer', 'unsigned' => 1, 'autoincrement' => true));
        $options = array('primary' => array('id'));

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE "mytable" ("id" SERIAL, PRIMARY KEY("id"))', $this->adapter->pop());

        $name   = 'mytable';
        $fields = array('name'  => array('type' => 'char', 'length' => 10),
                         'type' => array('type' => 'integer', 'length' => 3));

        $options = array('primary' => array('name', 'type'));
        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE "mytable" ("name" CHAR(10), "type" INT, PRIMARY KEY("name", "type"))', $this->adapter->pop());

        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
    }
    public function testForeignKeyIdentifierQuoting(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $name = 'mytable';

        $fields = array('id'         => array('type' => 'boolean', 'primary' => true),
                        'foreignKey' => array('type' => 'integer'),
                        );
        $options = array('foreignKeys' => array(array('local'        => 'foreignKey',
                                                      'foreign'      => 'id',
                                                      'foreignTable' => 'sometable')),
                         );


        $sql = $this->export->createTableSql($name, $fields, $options);

        $this->assertEquals('CREATE TABLE "mytable" ("id" BOOLEAN, "foreignKey" INT)', $sql[0]);
        $this->assertEquals('ALTER TABLE "mytable" ADD FOREIGN KEY ("foreignKey") REFERENCES "sometable"("id") NOT DEFERRABLE INITIALLY IMMEDIATE', $sql[1]);

        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
    }
    public function testCreateTableSupportsDefaultAttribute(): void
    {
        $name   = 'mytable';
        $fields = array('name'       => array('type' => 'char', 'length' => 10, 'default' => 'def'),
                         'type'      => array('type' => 'integer', 'length' => 3, 'default' => 12),
                         'is_active' => array('type' => 'boolean', 'default' => '0'),
                         'is_admin'  => array('type' => 'boolean', 'default' => 'true'),
                         );

        $options = array('primary' => array('name', 'type'));
        $this->export->createTable($name, $fields, $options);

        $this->assertEquals("CREATE TABLE mytable (name CHAR(10) DEFAULT 'def', type INT DEFAULT 12, is_active BOOLEAN DEFAULT 'false', is_admin BOOLEAN DEFAULT 'true', PRIMARY KEY(name, type))", $this->adapter->pop());
    }
    public function testCreateTableSupportsMultiplePks(): void
    {
        $name   = 'mytable';
        $fields = array('name'  => array('type' => 'char', 'length' => 10),
                         'type' => array('type' => 'integer', 'length' => 3));

        $options = array('primary' => array('name', 'type'));
        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (name CHAR(10), type INT, PRIMARY KEY(name, type))', $this->adapter->pop());
    }
    public function testExportSql(): void
    {
        $sql = $this->export->exportClassesSql(array('FooRecord', 'FooReferenceRecord', 'FooLocallyOwned', 'FooForeignlyOwned', 'FooForeignlyOwnedWithPK', 'FooBarRecord', 'BarRecord'));
        //dirname(__FILE__) . DIRECTORY_SEPARATOR . '_files');

        $this->assertEquals(array( 0        => 'CREATE TABLE foo_reference (foo1 BIGINT, foo2 BIGINT, PRIMARY KEY(foo1, foo2))',
                                         1  => 'CREATE TABLE foo_locally_owned (id BIGSERIAL, name VARCHAR(200), PRIMARY KEY(id))',
                                         2  => 'CREATE TABLE foo_foreignly_owned_with_pk (id BIGSERIAL, name VARCHAR(200), PRIMARY KEY(id))',
                                         3  => 'CREATE TABLE foo_foreignly_owned (id BIGSERIAL, name VARCHAR(200), fooid BIGINT, PRIMARY KEY(id))',
                                         4  => 'CREATE TABLE foo_bar_record (fooid BIGINT, barid BIGINT, PRIMARY KEY(fooid, barid))',
                                         5  => 'CREATE TABLE foo (id BIGSERIAL, name VARCHAR(200) NOT NULL, parent_id BIGINT, local_foo BIGINT, PRIMARY KEY(id))',
                                         6  => 'CREATE TABLE bar (id BIGSERIAL, name VARCHAR(200), PRIMARY KEY(id))',
                                         7  => 'ALTER TABLE foo_reference ADD CONSTRAINT foo_reference_foo1_foo_id FOREIGN KEY (foo1) REFERENCES foo(id) NOT DEFERRABLE INITIALLY IMMEDIATE',
                                         8  => 'ALTER TABLE foo_bar_record ADD CONSTRAINT foo_bar_record_fooid_foo_id FOREIGN KEY (fooid) REFERENCES foo(id) NOT DEFERRABLE INITIALLY IMMEDIATE',
                                         9  => 'ALTER TABLE foo ADD CONSTRAINT foo_parent_id_foo_id FOREIGN KEY (parent_id) REFERENCES foo(id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE',
                                         10 => 'ALTER TABLE foo ADD CONSTRAINT foo_local_foo_foo_locally_owned_id FOREIGN KEY (local_foo) REFERENCES foo_locally_owned(id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE',
                                         ), $sql);
    }

    public function testAlterTableSql(): void
    {
        $changes = array(
            'add'    => array('newfield' => array('type' => 'int')),
            'remove' => array('oldfield' => array()),
        );

        $sql = $this->export->alterTableSql('mytable', $changes);

        $this->assertEquals(array(
            0 => 'ALTER TABLE mytable ADD newfield INT',
            1 => 'ALTER TABLE mytable DROP oldfield',
        ), $sql);
    }

    public function testAlterTableSqlIdentifierQuoting(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $changes = array(
            'add'    => array('newfield' => array('type' => 'int')),
            'remove' => array('oldfield' => array()),
        );

        $sql = $this->export->alterTableSql('mytable', $changes);

        $this->assertEquals(array(
            0 => 'ALTER TABLE "mytable" ADD "newfield" INT',
            1 => 'ALTER TABLE "mytable" DROP "oldfield"',
        ), $sql);
    }
}
