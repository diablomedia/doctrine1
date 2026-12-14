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
 * Doctrine_Export_MysqlTestCase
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
class Doctrine_Export_MysqlTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Mysql';
    protected const MODULE = 'export';

    public function prepareTables()
    {
    }

    public function prepareData()
    {
    }

    public function testAlterTableThrowsExceptionWithoutValidTableName(): void
    {
        $this->expectException(Doctrine_Export_Exception::class);
        $this->export->alterTable(0, array(), array());
    }

    public function testCreateTableExecutesSql(): void
    {
        $name = 'mytable';

        $fields  = array('id' => array('type' => 'integer', 'unsigned' => 1));
        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id INT UNSIGNED) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsDefaultTableType(): void
    {
        $name = 'mytable';

        $fields = array('id' => array('type' => 'integer', 'unsigned' => 1));

        $this->export->createTable($name, $fields);

        // INNODB is the default type
        $this->assertEquals('CREATE TABLE mytable (id INT UNSIGNED) ENGINE = INNODB', $this->adapter->pop());
    }

    public function testCreateTableNormalizesBooleanDefaults(): void
    {
        $fields = array(
            'a' => array('type' => 'boolean', 'default' => 'false', 'notnull' => true),
            'b' => array('type' => 'boolean', 'default' => 'true', 'notnull' => true),
            'c' => array('type' => 'boolean', 'default' => false),
            'd' => array('type' => 'boolean', 'default' => true),
            'e' => array('type' => 'boolean', 'default' => 0),
            'f' => array('type' => 'boolean', 'default' => '1'),
            'g' => array('type' => 'boolean', 'default' => ''),
        );

        $this->export->createTable('mytable', $fields);

        $this->assertEquals(
            'CREATE TABLE mytable (a TINYINT(1) DEFAULT 0 NOT NULL, b TINYINT(1) DEFAULT 1 NOT NULL, c TINYINT(1) DEFAULT 0, d TINYINT(1) DEFAULT 1, e TINYINT(1) DEFAULT 0, f TINYINT(1) DEFAULT 1, g TINYINT(1) DEFAULT NULL) ENGINE = INNODB',
            $this->adapter->pop()
        );
    }

    public function testCreateTableRejectsFractionalBooleanDefault(): void
    {
        $this->expectException(Doctrine_Export_Exception::class);
        $this->export->createTable('mytable', array(
            'flag' => array('type' => 'boolean', 'default' => 0.5),
        ));
    }

    public function testCreateTableSupportsMultiplePks(): void
    {
        $name   = 'mytable';
        $fields = array('name'  => array('type' => 'char', 'length' => 10),
                         'type' => array('type' => 'integer', 'length' => 3));

        $options = array('primary' => array('name', 'type'));
        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (name CHAR(10), type MEDIUMINT, PRIMARY KEY(name, type)) ENGINE = INNODB', $this->adapter->pop());
    }

    public function testCreateTableSupportsAutoincPks(): void
    {
        $name = 'mytable';

        $fields  = array('id' => array('type' => 'integer', 'unsigned' => 1, 'autoincrement' => true));
        $options = array('primary' => array('id'),
                        'type'     => 'INNODB');

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id INT UNSIGNED AUTO_INCREMENT, PRIMARY KEY(id)) ENGINE = INNODB', $this->adapter->pop());
    }

    public function testCreateTableSupportsCharType(): void
    {
        $name = 'mytable';

        $fields  = array('id' => array('type' => 'char', 'length' => 3));
        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id CHAR(3)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsCharType2(): void
    {
        $name = 'mytable';

        $fields  = array('id' => array('type' => 'char'));
        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id CHAR(255)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsVarcharType(): void
    {
        $name = 'mytable';

        $fields  = array('id' => array('type' => 'varchar', 'length' => '100'));
        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id VARCHAR(100)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsIntegerType(): void
    {
        $name = 'mytable';

        $fields  = array('id' => array('type' => 'integer', 'length' => '10'));
        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id BIGINT) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsBlobType(): void
    {
        $name = 'mytable';

        $fields  = array('content' => array('type' => 'blob'));
        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (content LONGBLOB) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsBlobType2(): void
    {
        $name = 'mytable';

        $fields  = array('content' => array('type' => 'blob', 'length' => 2000));
        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (content BLOB) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsBooleanType(): void
    {
        $name = 'mytable';

        $fields  = array('id' => array('type' => 'boolean'));
        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id TINYINT(1)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsEnumType(): void
    {
        $name = 'mytable';

        $fields = array(
            'letter' => array(
                'type'    => 'enum',
                'values'  => array('a', 'b', 'c'),
                'default' => 'a',
                'notnull' => true,
                'length'  => '1',
            )
        );

        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        // Native enum support not enabled, should be VARCHAR
        $this->assertEquals(
            "CREATE TABLE mytable (letter VARCHAR(1) DEFAULT 'a' NOT NULL) ENGINE = MYISAM",
            $this->adapter->pop()
        );

        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_ENUM, true);
        $this->export->createTable($name, $fields, $options);

        $this->assertEquals(
            "CREATE TABLE mytable (letter ENUM('a', 'b', 'c') DEFAULT 'a' NOT NULL) ENGINE = MYISAM",
            $this->adapter->pop()
        );
    }

    public function testCreateTableSupportsSetType(): void
    {
        $name = 'mytable';

        $fields = array(
            'letter' => array(
                'type'    => 'set',
                'values'  => array('a', 'b', 'c'),
                'default' => 'a',
                'notnull' => true,
            )
        );

        $options = array('type' => 'MYISAM');

        $this->export->createTable($name, $fields, $options);

        // Native Set not enabled, should be VARCHAR
        $this->assertEquals(
            "CREATE TABLE mytable (letter VARCHAR(5) DEFAULT 'a' NOT NULL) ENGINE = MYISAM",
            $this->adapter->pop()
        );

        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_SET, true);
        $this->export->createTable($name, $fields, $options);

        $this->assertEquals(
            "CREATE TABLE mytable (letter SET('a', 'b', 'c') DEFAULT 'a' NOT NULL) ENGINE = MYISAM",
            $this->adapter->pop()
        );
    }

    public function testCreateTableSupportsForeignKeys(): void
    {
        $name = 'mytable';

        $fields = array('id'         => array('type' => 'boolean', 'primary' => true),
                        'foreignKey' => array('type' => 'integer')
                        );
        $options = array('type'        => 'INNODB',
                         'foreignKeys' => array(array('local'        => 'foreignKey',
                                                      'foreign'      => 'id',
                                                      'foreignTable' => 'sometable'))
                         );


        $sql = $this->export->createTableSql($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id TINYINT(1), foreignKey INT, INDEX foreignKey_idx (foreignKey)) ENGINE = INNODB', $sql[0]);
        $this->assertEquals('ALTER TABLE mytable ADD FOREIGN KEY (foreignKey) REFERENCES sometable(id)', $sql[1]);
    }

    public function testForeignKeyIdentifierQuoting(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $name = 'mytable';

        $fields = array('id'         => array('type' => 'boolean', 'primary' => true),
                        'foreignKey' => array('type' => 'integer')
                        );
        $options = array('type'        => 'INNODB',
                         'foreignKeys' => array(array('local'        => 'foreignKey',
                                                      'foreign'      => 'id',
                                                      'foreignTable' => 'sometable'))
                         );


        $sql = $this->export->createTableSql($name, $fields, $options);

        $this->assertEquals('CREATE TABLE `mytable` (`id` TINYINT(1), `foreignKey` INT, INDEX `foreignKey_idx` (`foreignKey`)) ENGINE = INNODB', $sql[0]);
        $this->assertEquals('ALTER TABLE `mytable` ADD FOREIGN KEY (`foreignKey`) REFERENCES `sometable`(`id`)', $sql[1]);

        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
    }

    public function testIndexIdentifierQuoting(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $fields = array('id'    => array('type' => 'integer', 'unsigned' => 1, 'autoincrement' => true),
                         'name' => array('type' => 'string', 'length' => 4),
                         );

        $options = array('primary' => array('id'),
                         'indexes' => array('myindex' => array('fields' => array('id', 'name')))
                         );

        $this->export->createTable('sometable', $fields, $options);

        //this was the old line, but it looks like the table is created first
        //and then the index so i replaced it with the ones below
        //$this->assertEquals($var, 'CREATE TABLE sometable (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(4), INDEX myindex (id, name))');

        $this->assertEquals('CREATE TABLE `sometable` (`id` INT UNSIGNED AUTO_INCREMENT, `name` VARCHAR(4), INDEX `myindex_idx` (`id`, `name`), PRIMARY KEY(`id`)) ENGINE = INNODB', $this->adapter->pop());

        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
    }

    public function testCreateTableDoesNotAutoAddIndexesWhenIndexForFkFieldAlreadyExists(): void
    {
        $name = 'mytable';

        $fields = array('id'         => array('type' => 'boolean', 'primary' => true),
                        'foreignKey' => array('type' => 'integer')
                        );
        $options = array('type'        => 'INNODB',
                         'foreignKeys' => array(array('local'        => 'foreignKey',
                                                      'foreign'      => 'id',
                                                      'foreignTable' => 'sometable')),
                         'indexes' => array('myindex' => array('fields' => array('foreignKey'))),
                         );


        $sql = $this->export->createTableSql($name, $fields, $options);
        $this->assertEquals('CREATE TABLE mytable (id TINYINT(1), foreignKey INT, INDEX myindex_idx (foreignKey)) ENGINE = INNODB', $sql[0]);
        $this->assertEquals('ALTER TABLE mytable ADD FOREIGN KEY (foreignKey) REFERENCES sometable(id)', $sql[1]);
    }

    public function testCreateDatabaseExecutesSql(): void
    {
        $this->export->createDatabase('db');

        $this->assertEquals('CREATE DATABASE db', $this->adapter->pop());
    }

    public function testDropDatabaseExecutesSql(): void
    {
        $this->export->dropDatabase('db');

        $this->assertEquals('SET FOREIGN_KEY_CHECKS = 1', $this->adapter->pop());
        $this->assertEquals('DROP DATABASE db', $this->adapter->pop());
        $this->assertEquals('SET FOREIGN_KEY_CHECKS = 0', $this->adapter->pop());
    }

    public function testDropIndexExecutesSql(): void
    {
        $this->export->dropIndex('sometable', 'relevancy');

        $this->assertEquals('DROP INDEX relevancy_idx ON sometable', $this->adapter->pop());
    }

    public function testUnknownIndexSortingAttributeThrowsException(): void
    {
        $fields = array('id'   => array('sorting' => 'ASC'),
                        'name' => array('sorting' => 'unknown'));

        $this->expectException(Doctrine_Export_Exception::class);
        $this->export->getIndexFieldDeclarationList($fields);
    }

    public function testIndexDeclarationsSupportSortingAndLengthAttributes(): void
    {
        $fields = array('id'   => array('sorting' => 'ASC', 'length' => 10),
                        'name' => array('sorting' => 'DESC', 'length' => 1));

        $this->assertEquals('id(10) ASC, name(1) DESC', $this->export->getIndexFieldDeclarationList($fields));
    }

    public function testCreateTableSupportsIndexesUsingSingleFieldString(): void
    {
        $fields = array('id'    => array('type' => 'integer', 'unsigned' => 1, 'autoincrement' => true),
                         'name' => array('type' => 'string', 'length' => 4),
                         );

        $options = array('primary' => array('id'),
                         'indexes' => array('myindex' => array(
                                                    'fields' => 'name'))
                         );

        $this->export->createTable('sometable', $fields, $options);
        $this->assertEquals('CREATE TABLE sometable (id INT UNSIGNED AUTO_INCREMENT, name VARCHAR(4), INDEX myindex_idx (name), PRIMARY KEY(id)) ENGINE = INNODB', $this->adapter->pop());
    }

    public function testCreateTableSupportsIndexesWithCustomSorting(): void
    {
        $fields = array('id'    => array('type' => 'integer', 'unsigned' => 1, 'autoincrement' => true),
                         'name' => array('type' => 'string', 'length' => 4),
                         );

        $options = array('primary' => array('id'),
                         'indexes' => array('myindex' => array(
                                                    'fields' => array(
                                                            'id'   => array('sorting' => 'ASC'),
                                                            'name' => array('sorting' => 'DESC')
                                                                )
                                                            ))
                         );

        $this->export->createTable('sometable', $fields, $options);

        $this->assertEquals('CREATE TABLE sometable (id INT UNSIGNED AUTO_INCREMENT, name VARCHAR(4), INDEX myindex_idx (id ASC, name DESC), PRIMARY KEY(id)) ENGINE = INNODB', $this->adapter->pop());
    }
    public function testCreateTableSupportsFulltextIndexes(): void
    {
        $fields = array('id'       => array('type' => 'integer', 'unsigned' => 1, 'autoincrement' => true),
                         'content' => array('type' => 'string', 'length' => 4),
                         );

        $options = array('primary' => array('id'),
                         'indexes' => array('myindex' => array(
                                                    'fields' => array(
                                                            'content' => array('sorting' => 'DESC')
                                                                ),
                                                    'type' => 'fulltext',
                                                            )),
                         'type' => 'MYISAM',
                         );

        $this->export->createTable('sometable', $fields, $options);

        $this->assertEquals('CREATE TABLE sometable (id INT UNSIGNED AUTO_INCREMENT, content VARCHAR(4), FULLTEXT INDEX myindex_idx (content DESC), PRIMARY KEY(id)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsCompoundForeignKeys(): void
    {
        $name = 'mytable';

        $fields = array('id'   => array('type' => 'boolean', 'primary' => true),
                        'lang' => array('type' => 'integer', 'primary' => true)
                        );
        $options = array('type'        => 'INNODB',
                         'foreignKeys' => array(array('local'        => array('id', 'lang' ),
                                                      'foreign'      => array('id', 'lang'),
                                                      'foreignTable' => 'sometable'))
                         );

        $sql = $this->export->createTableSql($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id TINYINT(1), lang INT, INDEX id_idx (id), INDEX lang_idx (lang)) ENGINE = INNODB', $sql[0]);
        $this->assertEquals('ALTER TABLE mytable ADD FOREIGN KEY (id, lang) REFERENCES sometable(id, lang)', $sql[1]);
    }

    public function testCreateTableSupportsFieldCharset(): void
    {
        $sql = $this->export->createTableSql('mytable', array(
            'name' => array('type' => 'string', 'length' => 255, 'charset' => 'utf8'),
        ));

        $this->assertEquals('CREATE TABLE mytable (name VARCHAR(255) CHARACTER SET utf8) ENGINE = INNODB', $sql[0]);
    }

    public function testCreateTableSupportsFieldCollation(): void
    {
        $sql = $this->export->createTableSql('mytable', array(
            'name' => array('type' => 'string', 'length' => 255, 'collation' => 'utf8_general_ci'),
        ));

        $this->assertEquals('CREATE TABLE mytable (name VARCHAR(255) COLLATE utf8_general_ci) ENGINE = INNODB', $sql[0]);
    }
}
