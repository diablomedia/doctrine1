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
 * Doctrine_Export_OracleTestCase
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
class Doctrine_Export_OracleTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Oracle';
    protected const MODULE      = 'export';

    public function testForeignKeysOmitNoActionButKeepCascade(): void
    {
        $defaults = $this->export->getAdvancedForeignKeyOptions([]);
        self::assertSame($defaults, $this->export->getAdvancedForeignKeyOptions(['onDelete' => ' no Action ']));
        self::assertSame(' ON DELETE CASCADE' . $defaults, $this->export->getAdvancedForeignKeyOptions(['onDelete' => 'CASCADE']));
    }

    public function testSortedExportOrdersTableDependenciesWhenCommentsArePresent(): void
    {
        $table = $this->conn->getTable('Account');
        $table->setColumn('code', 'string', 10, ['comment' => 'Item code']);
        $table->setOption('comment', 'Account data');
        $statements = $this->export->exportClassesSql(['Account']);
        self::assertContains("COMMENT ON TABLE account IS 'Account data'", $statements);
        self::assertContains("COMMENT ON COLUMN account.code IS 'Item code'", $statements);

        $sorted = $this->export->exportSortedClassesSql(['Account'], false);
        self::assertStringStartsWith('CREATE TABLE account ', $sorted[0]);
        self::assertStringStartsWith('CREATE SEQUENCE ', $sorted[1]);
        self::assertStringStartsWith('DECLARE', $sorted[2]);
        self::assertStringStartsWith('CREATE TRIGGER ', $sorted[3]);
    }

    public function testAlterTableDistinguishesCheckingFromExecution(): void
    {
        $changes = ['remove' => ['code' => []]];
        self::assertInstanceOf(Doctrine_Export_Oracle::class, $this->export);
        self::assertFalse($this->export->alterTable('account', $changes, true));
        self::assertNull($this->export->alterTable('account', $changes));
        self::assertSame(['ALTER TABLE account DROP COLUMN code'], $this->adapter->getAll());
    }

    public function testCreateSequenceExecutesSql(): void
    {
        $sequenceName = 'sequence';
        $start        = 1;
        $query        = 'CREATE SEQUENCE ' . $sequenceName . '_seq START WITH ' . $start . ' INCREMENT BY 1 NOCACHE';

        $this->export->createSequence($sequenceName, $start);

        $this->assertEquals($query, $this->adapter->pop());
    }

    public function testDropSequenceExecutesSql(): void
    {
        $sequenceName = 'sequence';

        $query = 'DROP SEQUENCE ' . $sequenceName;

        $this->export->dropSequence($sequenceName);

        $this->assertEquals($this->adapter->pop(), $query . '_seq');
    }
    public function testCreateTableExecutesSql(): void
    {
        $name = 'mytable';

        $fields  = ['id' => ['type' => 'integer']];
        $options = ['type' => 'MYISAM'];

        $this->export->createTable($name, $fields);

        $this->assertEquals('COMMIT', $this->adapter->pop());
        $this->assertEquals('CREATE TABLE mytable (id INTEGER)', $this->adapter->pop());
        $this->assertEquals('BEGIN TRANSACTION', $this->adapter->pop());
    }
    public function testCreateTableSupportsDefaultAttribute(): void
    {
        $name   = 'mytable';
        $fields = ['name'  => ['type' => 'char', 'length' => 10, 'default' => 'def'],
            'type' => ['type' => 'integer', 'length' => 3, 'default' => 12],
        ];

        $options = ['primary' => ['name', 'type']];
        $this->export->createTable($name, $fields, $options);


        $this->assertEquals('COMMIT', $this->adapter->pop());
        $this->assertEquals('CREATE TABLE mytable (name CHAR(10) DEFAULT \'def\', type NUMBER(8) DEFAULT 12, PRIMARY KEY(name, type))', $this->adapter->pop());
        $this->assertEquals('BEGIN TRANSACTION', $this->adapter->pop());
    }

    public function testCreateTableWithOwnParams(): void
    {
        $this->conn->setParam('char_unit', 'CHAR');
        $this->conn->setParam('varchar2_max_length', 1000);

        $fields = [
            'type'  => ['type' => 'char', 'length' => 10, 'default' => 'admin'],
            'name'  => ['type' => 'string', 'length' => 1000],
            'about' => ['type' => 'string', 'length' => 1001, 'default' => 'def'],
        ];

        $sql = $this->export->createTableSql('mytable', $fields);
        $this->assertEquals("CREATE TABLE mytable (type CHAR(10 CHAR) DEFAULT 'admin', name VARCHAR2(1000 CHAR), about CLOB DEFAULT 'def')", $sql[0]);

        $this->conn->setParam('char_unit', null);
        $this->conn->setParam('varchar2_max_length', 4000);
    }

    public function testCreateTableSupportsMultiplePks(): void
    {
        $name   = 'mytable';
        $fields = ['name'  => ['type' => 'char', 'length' => 10],
            'type' => ['type' => 'integer', 'length' => 3]];

        $options = ['primary' => ['name', 'type']];
        $this->export->createTable($name, $fields, $options);


        $this->assertEquals('COMMIT', $this->adapter->pop());
        $this->assertEquals('CREATE TABLE mytable (name CHAR(10), type NUMBER(8), PRIMARY KEY(name, type))', $this->adapter->pop());
        $this->assertEquals('BEGIN TRANSACTION', $this->adapter->pop());
    }
    public function testCreateTableSupportsAutoincPks(): void
    {
        $name = 'mytable';

        $fields = ['id' => ['type' => 'integer', 'autoincrement' => true]];


        $this->export->createTable($name, $fields);

        $this->assertEquals('COMMIT', $this->adapter->pop());
        $this->assertEquals('CREATE TRIGGER', substr($this->adapter->pop(), 0, 14));
        $this->assertEquals('CREATE SEQUENCE MYTABLE_seq START WITH 1 INCREMENT BY 1 NOCACHE', $this->adapter->pop());
        $this->assertEquals('DECLARE', substr($this->adapter->pop(), 0, 7));
        $this->assertEquals('CREATE TABLE mytable (id INTEGER)', $this->adapter->pop());
        $this->assertEquals('BEGIN TRANSACTION', $this->adapter->pop());
    }

    public function testCreateTableSupportsCharType(): void
    {
        $name = 'mytable';

        $fields = ['id' => ['type' => 'char', 'length' => 3]];

        $this->export->createTable($name, $fields);

        $this->adapter->pop();
        $this->assertEquals('CREATE TABLE mytable (id CHAR(3))', $this->adapter->pop());
    }
    public function testCreateTableSupportsUniqueConstraint(): void
    {
        $fields = ['id'    => ['type' => 'integer', 'unsigned' => 1, 'autoincrement' => true, 'unique' => true],
            'name' => ['type' => 'string', 'length' => 4],
        ];

        $options = ['primary' => ['id'],
        ];

        $sql = $this->export->createTableSql('sometable', $fields, $options);

        $this->assertEquals('CREATE TABLE sometable (id INTEGER UNIQUE, name VARCHAR2(4), PRIMARY KEY(id))', $sql[0]);
    }
    public function testCreateTableSupportsIndexes(): void
    {
        $fields = ['id'    => ['type' => 'integer', 'unsigned' => 1, 'autoincrement' => true, 'unique' => true],
            'name' => ['type' => 'string', 'length' => 4],
        ];

        $options = ['primary' => ['id'],
            'indexes' => ['myindex' => ['fields' => ['id', 'name']]],
        ];

        $sql = $this->export->createTableSql('sometable', $fields, $options);

        $this->assertEquals('CREATE TABLE sometable (id INTEGER UNIQUE, name VARCHAR2(4), PRIMARY KEY(id))', $sql[0]);
        $this->assertEquals('CREATE INDEX myindex ON sometable (id, name)', $sql[4]);

        $fields = ['id'       => ['type' => 'integer', 'unisgned' => 1, 'autoincrement' => true],
            'name'     => ['type' => 'string', 'length' => 4],
            'category' => ['type' => 'integer', 'length' => 2],
        ];
        $options = ['primary' => ['id'],
            'indexes' => ['category_index' => ['fields' => ['category']], 'unique_index' => ['type' => 'unique', 'fields' => ['id', 'name']]],
        ];
        $sql = $this->export->createTableSql('sometable', $fields, $options);
        $this->assertEquals('CREATE TABLE sometable (id INTEGER, name VARCHAR2(4), category NUMBER(5), PRIMARY KEY(id), CONSTRAINT unique_index UNIQUE (id, name))', $sql[0]);
        $this->assertEquals('CREATE INDEX category_index ON sometable (category)', $sql[4]);
        self::assertCount(5, $sql, 'The inline unique constraint must not produce a second index.');
    }

    public function testIdentifierQuoting(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);

        $fields = ['id'   => ['type' => 'integer', 'unsigned' => 1, 'autoincrement' => true],
            'name' => ['type' => 'string', 'length' => 4],
        ];
        $options = ['primary' => ['id'],
            'indexes' => ['myindex' => ['fields' => ['id', 'name']]],
        ];

        $sql = $this->export->createTableSql('sometable', $fields, $options);
        $this->assertEquals('CREATE TABLE "sometable" ("id" INTEGER, "name" VARCHAR2(4), PRIMARY KEY("id"))', $sql[0]);
        $this->assertEquals('DECLARE
  constraints_Count NUMBER;
BEGIN
  SELECT COUNT(CONSTRAINT_NAME) INTO constraints_Count FROM USER_CONSTRAINTS WHERE TABLE_NAME = \'sometable\' AND CONSTRAINT_TYPE = \'P\';
  IF constraints_Count = 0 THEN
    EXECUTE IMMEDIATE \'ALTER TABLE "sometable" ADD CONSTRAINT "sometable_AI_PK_idx" PRIMARY KEY ("id")\';
  END IF;
END;', $sql[1]);
        $this->assertEquals('CREATE SEQUENCE "sometable_seq" START WITH 1 INCREMENT BY 1 NOCACHE', $sql[2]);
        $this->assertEquals('CREATE TRIGGER "sometable_AI_PK"
   BEFORE INSERT
   ON "sometable"
   FOR EACH ROW
DECLARE
   last_Sequence NUMBER;
   last_InsertID NUMBER;
BEGIN
   IF (:NEW."id" IS NULL OR :NEW."id" = 0) THEN
      SELECT "sometable_seq".NEXTVAL INTO :NEW."id" FROM DUAL;
   ELSE
      SELECT NVL(Last_Number, 0) INTO last_Sequence
        FROM User_Sequences
       WHERE UPPER(Sequence_Name) = UPPER(\'sometable_seq\');
      SELECT :NEW."id" INTO last_InsertID FROM DUAL;
      WHILE (last_InsertID > last_Sequence) LOOP
         SELECT "sometable_seq".NEXTVAL INTO last_Sequence FROM DUAL;
      END LOOP;
   END IF;
END;', $sql[3]);
        $this->assertEquals('CREATE INDEX "myindex" ON "sometable" ("id", "name")', $sql[4]);

        // test dropping sequence
        $sql = $this->export->dropSequenceSql('sometable');
        $this->assertEquals('DROP SEQUENCE "sometable_seq"', $sql);

        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, false);
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['secret', 'secret'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['', 'example'])]
    public function testEmulatedDatabaseUsesConfiguredPasswordOrDatabaseName(string $password, string $expected): void
    {
        $connection = $this->getMockBuilder(Doctrine_Connection_Oracle::class)
            ->setConstructorArgs([$this->manager, $this->adapter])
            ->onlyMethods(['__get'])
            ->getMock();
        $connection->method('__get')->with('dsn')->willReturn(['password' => $password]);
        $connection->setAttribute(Doctrine_Core::ATTR_EMULATE_DATABASE, true);
        $export = new Doctrine_Export_Oracle($connection);
        self::assertTrue($export->createDatabase('example'));
        self::assertSame("CREATE USER example IDENTIFIED BY $expected", $this->adapter->getAll()[0]);
    }

    public function testUnsupportedIndexTypeRaisesAnExportException(): void
    {
        $this->expectException(Doctrine_Export_Exception::class);
        $this->expectExceptionMessage('Unknown type spatial for index place');
        $this->export->getIndexDeclaration('place', ['type' => 'spatial', 'fields' => ['location']]);
    }

    public function testAddAndChangeUseSeparateFieldLists(): void
    {
        $field = ['type' => 'string', 'length' => 20];
        self::assertInstanceOf(Doctrine_Export_Oracle::class, $this->export);
        $this->export->alterTable('account', ['add' => ['code' => $field], 'change' => ['label' => ['definition' => $field]]]);
        [$add, $change] = $this->adapter->getAll();
        self::assertStringStartsWith('ALTER TABLE account ADD (code ', $add);
        self::assertStringStartsWith('ALTER TABLE account MODIFY (label ', $change);
        self::assertStringNotContainsString('code', $change);
    }
}
