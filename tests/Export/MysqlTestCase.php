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
    protected const MODULE      = 'export';

    public function prepareTables(): void {}

    public function prepareData(): void {}

    public function testAlterTableThrowsExceptionWithoutValidTableName(): void
    {
        $this->expectException(Doctrine_Export_Exception::class);
        $this->export->alterTable(0, [], []);
    }

    public function testCreateTableExecutesSql(): void
    {
        $name = 'mytable';

        $fields  = ['id' => ['type' => 'integer', 'unsigned' => 1]];
        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id INT UNSIGNED) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsDefaultTableType(): void
    {
        $name = 'mytable';

        $fields = ['id' => ['type' => 'integer', 'unsigned' => 1]];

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
        $fields = ['name'  => ['type' => 'char', 'length' => 10],
            'type' => ['type' => 'integer', 'length' => 3]];

        $options = ['primary' => ['name', 'type']];
        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (name CHAR(10), type MEDIUMINT, PRIMARY KEY(name, type)) ENGINE = INNODB', $this->adapter->pop());
    }

    public function testCreateTableSupportsAutoincPks(): void
    {
        $name = 'mytable';

        $fields  = ['id' => ['type' => 'integer', 'unsigned' => 1, 'autoincrement' => true]];
        $options = ['primary' => ['id'],
            'type'     => 'INNODB'];

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id INT UNSIGNED AUTO_INCREMENT, PRIMARY KEY(id)) ENGINE = INNODB', $this->adapter->pop());
    }

    public function testCreateTableSupportsCharType(): void
    {
        $name = 'mytable';

        $fields  = ['id' => ['type' => 'char', 'length' => 3]];
        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id CHAR(3)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsCharType2(): void
    {
        $name = 'mytable';

        $fields  = ['id' => ['type' => 'char']];
        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id CHAR(255)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsVarcharType(): void
    {
        $name = 'mytable';

        $fields  = ['id' => ['type' => 'varchar', 'length' => '100']];
        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id VARCHAR(100)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsIntegerType(): void
    {
        $name = 'mytable';

        $fields  = ['id' => ['type' => 'integer', 'length' => '10']];
        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id BIGINT) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsBlobType(): void
    {
        $name = 'mytable';

        $fields  = ['content' => ['type' => 'blob']];
        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (content LONGBLOB) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsBlobType2(): void
    {
        $name = 'mytable';

        $fields  = ['content' => ['type' => 'blob', 'length' => 2000]];
        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (content BLOB) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsBooleanType(): void
    {
        $name = 'mytable';

        $fields  = ['id' => ['type' => 'boolean']];
        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id TINYINT(1)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsEnumType(): void
    {
        $name = 'mytable';

        $fields = [
            'letter' => [
                'type'    => 'enum',
                'values'  => ['a', 'b', 'c'],
                'default' => 'a',
                'notnull' => true,
                'length'  => '1',
            ],
        ];

        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        // Native enum support not enabled, should be VARCHAR
        $this->assertEquals(
            "CREATE TABLE mytable (letter VARCHAR(1) DEFAULT 'a' NOT NULL) ENGINE = MYISAM",
            $this->adapter->pop(),
        );

        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_ENUM, true);
        $this->export->createTable($name, $fields, $options);

        $this->assertEquals(
            "CREATE TABLE mytable (letter ENUM('a', 'b', 'c') DEFAULT 'a' NOT NULL) ENGINE = MYISAM",
            $this->adapter->pop(),
        );
    }

    public function testCreateTableSupportsSetType(): void
    {
        $name = 'mytable';

        $fields = [
            'letter' => [
                'type'    => 'set',
                'values'  => ['a', 'b', 'c'],
                'default' => 'a',
                'notnull' => true,
            ],
        ];

        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields, $options);

        // Native Set not enabled, should be VARCHAR
        $this->assertEquals(
            "CREATE TABLE mytable (letter VARCHAR(5) DEFAULT 'a' NOT NULL) ENGINE = MYISAM",
            $this->adapter->pop(),
        );

        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_SET, true);
        $this->export->createTable($name, $fields, $options);

        $this->assertEquals(
            "CREATE TABLE mytable (letter SET('a', 'b', 'c') DEFAULT 'a' NOT NULL) ENGINE = MYISAM",
            $this->adapter->pop(),
        );
    }

    public function testCreateTableSupportsForeignKeys(): void
    {
        $name = 'mytable';

        $fields = ['id'         => ['type' => 'boolean', 'primary' => true],
            'foreignKey' => ['type' => 'integer'],
        ];
        $options = ['type'        => 'INNODB',
            'foreignKeys' => [['local'        => 'foreignKey',
                'foreign'      => 'id',
                'foreignTable' => 'sometable']],
        ];


        $sql = $this->export->createTableSql($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id TINYINT(1), foreignKey INT, INDEX foreignKey_idx (foreignKey)) ENGINE = INNODB', $sql[0]);
        $this->assertEquals('ALTER TABLE mytable ADD FOREIGN KEY (foreignKey) REFERENCES sometable(id)', $sql[1]);
    }

    public function testForeignKeyIdentifierQuoting(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $name = 'mytable';

        $fields = ['id'         => ['type' => 'boolean', 'primary' => true],
            'foreignKey' => ['type' => 'integer'],
        ];
        $options = ['type'        => 'INNODB',
            'foreignKeys' => [['local'        => 'foreignKey',
                'foreign'      => 'id',
                'foreignTable' => 'sometable']],
        ];


        $sql = $this->export->createTableSql($name, $fields, $options);

        $this->assertEquals('CREATE TABLE `mytable` (`id` TINYINT(1), `foreignKey` INT, INDEX `foreignKey_idx` (`foreignKey`)) ENGINE = INNODB', $sql[0]);
        $this->assertEquals('ALTER TABLE `mytable` ADD FOREIGN KEY (`foreignKey`) REFERENCES `sometable`(`id`)', $sql[1]);

        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
    }

    public function testIndexIdentifierQuoting(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $fields = ['id'    => ['type' => 'integer', 'unsigned' => 1, 'autoincrement' => true],
            'name' => ['type' => 'string', 'length' => 4],
        ];

        $options = ['primary' => ['id'],
            'indexes' => ['myindex' => ['fields' => ['id', 'name']]],
        ];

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

        $fields = ['id'         => ['type' => 'boolean', 'primary' => true],
            'foreignKey' => ['type' => 'integer'],
        ];
        $options = ['type'        => 'INNODB',
            'foreignKeys' => [['local'        => 'foreignKey',
                'foreign'      => 'id',
                'foreignTable' => 'sometable']],
            'indexes' => ['myindex' => ['fields' => ['foreignKey']]],
        ];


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
        $fields = ['id'   => ['sorting' => 'ASC'],
            'name' => ['sorting' => 'unknown']];

        $this->expectException(Doctrine_Export_Exception::class);
        $this->export->getIndexFieldDeclarationList($fields);
    }

    public function testIndexDeclarationsSupportSortingAndLengthAttributes(): void
    {
        $fields = ['id'   => ['sorting' => 'ASC', 'length' => 10],
            'name' => ['sorting' => 'DESC', 'length' => 1]];

        $this->assertEquals('id(10) ASC, name(1) DESC', $this->export->getIndexFieldDeclarationList($fields));
    }

    public function testCreateTableSupportsIndexesUsingSingleFieldString(): void
    {
        $fields = ['id'    => ['type' => 'integer', 'unsigned' => 1, 'autoincrement' => true],
            'name' => ['type' => 'string', 'length' => 4],
        ];

        $options = ['primary' => ['id'],
            'indexes' => ['myindex' => [
                'fields' => 'name']],
        ];

        $this->export->createTable('sometable', $fields, $options);
        $this->assertEquals('CREATE TABLE sometable (id INT UNSIGNED AUTO_INCREMENT, name VARCHAR(4), INDEX myindex_idx (name), PRIMARY KEY(id)) ENGINE = INNODB', $this->adapter->pop());
    }

    public function testCreateTableSupportsIndexesWithCustomSorting(): void
    {
        $fields = ['id'    => ['type' => 'integer', 'unsigned' => 1, 'autoincrement' => true],
            'name' => ['type' => 'string', 'length' => 4],
        ];

        $options = ['primary' => ['id'],
            'indexes' => ['myindex' => [
                'fields' => [
                    'id'   => ['sorting' => 'ASC'],
                    'name' => ['sorting' => 'DESC'],
                ],
            ]],
        ];

        $this->export->createTable('sometable', $fields, $options);

        $this->assertEquals('CREATE TABLE sometable (id INT UNSIGNED AUTO_INCREMENT, name VARCHAR(4), INDEX myindex_idx (id ASC, name DESC), PRIMARY KEY(id)) ENGINE = INNODB', $this->adapter->pop());
    }
    public function testCreateTableSupportsFulltextIndexes(): void
    {
        $fields = ['id'       => ['type' => 'integer', 'unsigned' => 1, 'autoincrement' => true],
            'content' => ['type' => 'string', 'length' => 4],
        ];

        $options = ['primary' => ['id'],
            'indexes' => ['myindex' => [
                'fields' => [
                    'content' => ['sorting' => 'DESC'],
                ],
                'type' => 'fulltext',
            ]],
            'type' => 'MYISAM',
        ];

        $this->export->createTable('sometable', $fields, $options);

        $this->assertEquals('CREATE TABLE sometable (id INT UNSIGNED AUTO_INCREMENT, content VARCHAR(4), FULLTEXT INDEX myindex_idx (content DESC), PRIMARY KEY(id)) ENGINE = MYISAM', $this->adapter->pop());
    }

    public function testCreateTableSupportsCompoundForeignKeys(): void
    {
        $name = 'mytable';

        $fields = ['id'   => ['type' => 'boolean', 'primary' => true],
            'lang' => ['type' => 'integer', 'primary' => true],
        ];
        $options = ['type'        => 'INNODB',
            'foreignKeys' => [['local'        => ['id', 'lang' ],
                'foreign'      => ['id', 'lang'],
                'foreignTable' => 'sometable']],
        ];

        $sql = $this->export->createTableSql($name, $fields, $options);

        $this->assertEquals('CREATE TABLE mytable (id TINYINT(1), lang INT, INDEX id_idx (id), INDEX lang_idx (lang)) ENGINE = INNODB', $sql[0]);
        $this->assertEquals('ALTER TABLE mytable ADD FOREIGN KEY (id, lang) REFERENCES sometable(id, lang)', $sql[1]);
    }

    public function testCreateTableSupportsFieldCharset(): void
    {
        $sql = $this->export->createTableSql('mytable', [
            'name' => ['type' => 'string', 'length' => 255, 'charset' => 'utf8'],
        ]);

        $this->assertEquals('CREATE TABLE mytable (name VARCHAR(255) CHARACTER SET utf8) ENGINE = INNODB', $sql[0]);
    }

    public function testCreateTableSupportsFieldCollation(): void
    {
        $sql = $this->export->createTableSql('mytable', [
            'name' => ['type' => 'string', 'length' => 255, 'collation' => 'utf8_general_ci'],
        ]);

        $this->assertEquals('CREATE TABLE mytable (name VARCHAR(255) COLLATE utf8_general_ci) ENGINE = INNODB', $sql[0]);
    }
}
