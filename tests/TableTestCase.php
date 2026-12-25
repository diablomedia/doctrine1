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
 * Doctrine_TableTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_TableTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testTableOptionsDistinguishFalseFromMissing(): void
    {
        $table = $this->conn->getTable('User');
        $table->setOption('enabled', false);
        self::assertFalse($table->getOption('enabled'));
        self::assertFalse($table->__get('enabled'));
        self::assertNull($table->getOption('unknown'));
        self::assertNull($table->__get('unknown'));
    }

    public function testUnmappedNamesOnlyLowercaseTheColumnName(): void
    {
        $table = $this->conn->getTable('User');
        self::assertSame('extraid', $table->getColumnName('ExtraId'));
        self::assertSame('ExtraId', $table->getFieldName('ExtraId'));
    }

    public function testInitializingNewTableWorksWithoutConnection(): void
    {
        $table = new Doctrine_Table('Test', $this->conn);

        $this->assertEquals('Test', $table->getComponentName());
    }

    public function testFieldConversion(): void
    {
        $table = $this->conn->getTable('FieldNameTest');
        if ($this->conn instanceof Doctrine_Connection_Mysql) {
            // This test assigns both fields explicitly. MySQL rejects the serialized TEXT defaults.
            $table->setColumnOption('someArray', 'default', null);
            $table->setColumnOption('someObject', 'default', null);
        }
        $table->export();
        $this->dbh->setAttribute(PDO::ATTR_CASE, PDO::CASE_UPPER);

        $t = new FieldNameTest();

        $t->someColumn = 'abc';
        $t->someEnum   = 'php';
        $t->someInt    = 1;
        $t->someArray  = [];
        $obj           = new StdClass();
        $t->someObject = $obj;

        $this->assertEquals('abc', $t->someColumn);
        $this->assertEquals('php', $t->someEnum);
        $this->assertEquals(1, $t->someInt);
        $this->assertEquals([], $t->someArray);
        $this->assertEquals($t->someObject, $obj);

        $t->save();

        $this->assertEquals('abc', $t->someColumn);
        $this->assertEquals('php', $t->someEnum);
        $this->assertEquals(1, $t->someInt);
        $this->assertEquals([], $t->someArray);
        $this->assertEquals($t->someObject, $obj);

        $t->refresh();

        $this->assertEquals('abc', $t->someColumn);
        $this->assertEquals('php', $t->someEnum);
        $this->assertEquals(1, $t->someInt);
        $this->assertEquals([], $t->someArray);
        $this->assertEquals($t->someObject, $obj);

        $this->connection->clear();

        $t = $this->connection->getTable('FieldNameTest')->find(1);
        self::assertInstanceOf(FieldNameTest::class, $t);

        $this->assertEquals('abc', $t->someColumn);
        $this->assertEquals('php', $t->someEnum);
        $this->assertEquals(1, $t->someInt);
        $this->assertEquals([], $t->someArray);
        $this->assertEquals($t->someObject, $obj);

        $this->dbh->setAttribute(PDO::ATTR_CASE, PDO::CASE_NATURAL);
    }

    public function testGetForeignKey(): void
    {
        $fk = $this->objTable->getRelation('Group');
        $this->assertInstanceOf(Doctrine_Relation_Association::class, $fk);
        $this->assertInstanceOf(Doctrine_Table::class, $fk->getTable());
        $this->assertTrue($fk->getType() == Doctrine_Relation::MANY);
        $this->assertTrue($fk->getLocal() == 'user_id');
        $this->assertTrue($fk->getForeign() == 'group_id');

        $fk = $this->objTable->getRelation('Email');
        $this->assertInstanceOf(Doctrine_Relation_LocalKey::class, $fk);
        $this->assertInstanceOf(Doctrine_Table::class, $fk->getTable());
        $this->assertTrue($fk->getType() == Doctrine_Relation::ONE);
        $this->assertTrue($fk->getLocal() == 'email_id');
        $this->assertTrue($fk->getForeign() == $fk->getTable()->getIdentifier());


        $fk = $this->objTable->getRelation('Phonenumber');
        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $fk);
        $this->assertInstanceOf(Doctrine_Table::class, $fk->getTable());
        $this->assertTrue($fk->getType() == Doctrine_Relation::MANY);
        $this->assertTrue($fk->getLocal() == $this->objTable->getIdentifier());
        $this->assertTrue($fk->getForeign() == 'entity_id');
    }
    public function testGetComponentName(): void
    {
        $this->assertTrue($this->objTable->getComponentName() == 'User');
    }

    public function testGetTableName(): void
    {
        $this->assertTrue($this->objTable->tableName == 'entity');
    }

    public function testGetConnection(): void
    {
        $this->assertInstanceOf(Doctrine_Connection::class, $this->objTable->getConnection());
    }

    public function testGetData(): void
    {
        $this->assertTrue($this->objTable->getData() == []);
    }

    public function testSetSequenceName(): void
    {
        $this->objTable->sequenceName = 'test-seq';
        $this->assertEquals('test-seq', $this->objTable->sequenceName);
        $this->objTable->sequenceName = null;
    }

    public function testCreate(): void
    {
        $record = $this->objTable->create();
        $this->assertInstanceOf(Doctrine_Record::class, $record);
        $this->assertTrue($record->state() == Doctrine_Record::STATE_TCLEAN);
    }

    public function testFind(): void
    {
        $record = $this->objTable->find(4);
        $this->assertInstanceOf(User::class, $record);
        $this->assertSame($record, $this->objTable->find('4'));

        $row = $this->objTable->find('4', Doctrine_Core::HYDRATE_ARRAY);
        $this->assertIsArray($row);
        $this->assertEquals(4, $row['id']);
        $this->assertSame('zYne', $row['name']);

        $this->assertFalse($this->objTable->find(1)); // Group sharing the entity table
        $this->assertFalse($this->objTable->find(123));
        $this->assertFalse($this->objTable->find(null));
        $this->assertFalse($this->objTable->find(false));
    }

    public function testFindAll(): void
    {
        $users = $this->objTable->findAll();
        $this->assertCount(8, $users);
        $this->assertInstanceOf(Doctrine_Collection::class, $users);

        $users = $this->objTable->findAll(Doctrine_Core::HYDRATE_ARRAY);
        $this->assertIsArray($users);
        $this->assertEqualsCanonicalizing(range(4, 11), array_column($users, 'id'));
    }

    public function testFindByDql(): void
    {
        $users = $this->objTable->findByDql("name LIKE '%Arnold%'");
        $this->assertCount(1, $users);
        $this->assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertEquals('Arnold Schwarzenegger', $users[0]->name);
    }

    public function testFindByXXX(): void
    {
        $users = $this->objTable->findByName('zYne');
        $this->assertCount(1, $users);
        $this->assertInstanceOf(Doctrine_Collection::class, $users);
        $this->assertEquals(4, $users[0]->id);
    }

    public function testTreeDetectionFollowsTheConfiguredImplementation(): void
    {
        $table = new Doctrine_Table('TreeExample', $this->conn);
        self::assertFalse($table->isTree());
        $table->setOption('treeImpl', 'NestedSet');
        self::assertTrue($table->isTree());
    }

    public function testGetProxy(): void
    {
        $user = $this->objTable->getProxy(4);
        $this->assertInstanceOf(User::class, $user);
        $this->assertSame(Doctrine_Record::STATE_PROXY, $user->state());
        self::assertTrue($user->isInProxyState());
        $this->assertSame('zYne', $user->name);
        $this->assertSame(Doctrine_Record::STATE_CLEAN, $user->state());
        self::assertFalse($user->isInProxyState());
        $this->assertFalse($this->objTable->getProxy(123));
    }

    public function testEquivalentNumericFieldNamesDoNotAddAnAliasOption(): void
    {
        $table = new Doctrine_Table('Test', $this->conn);
        $table->setColumn('007 as 7', 'string', 20);

        self::assertArrayNotHasKey('alias', $table->getColumns()['007']);
    }

    public function testGetColumns(): void
    {
        $columns = $this->objTable->getColumns();
        $this->assertTrue(is_array($columns));
    }

    public function testApplyInheritance(): void
    {
        $this->assertEquals('id = 3 AND type = ?', $this->objTable->applyInheritance('id = 3'));
    }
}
