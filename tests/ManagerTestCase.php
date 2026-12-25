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
 * Doctrine_ManagerTestCase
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
class Doctrine_ManagerTestCase extends Doctrine_UnitTestCase
{
    /** @var Doctrine_Connection */
    protected $conn1;
    /** @var Doctrine_Connection */
    protected $conn2;
    /** @var string */
    protected $conn1_database;
    /** @var string */
    protected $conn2_database;

    public function testArrayConnectionOptionsPreserveOptionalCredentials(): void
    {
        $dsn = 'sqlite::memory:';
        $anonymous = $this->manager->openConnection([$dsn])->getOptions();
        self::assertNull($anonymous['username']);
        self::assertNull($anonymous['password']);

        $named = $this->manager->openConnection([$dsn, 'tester', 'sample'])->getOptions();
        self::assertSame('tester', $named['username']);
        self::assertSame('sample', $named['password']);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testClosingTheCurrentConnectionRestoresTheRemainingNamedConnection(): void
    {
        $other = $this->manager->openConnection(Doctrine_TestDatabase::connect(), 'other');
        self::assertSame($other, $this->manager->getCurrentConnection());
        $this->manager->closeConnection($other);
        self::assertSame($this->conn, $this->manager->getCurrentConnection());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUnknownConnectionThrows(): void
    {
        $this->expectException(Doctrine_Manager_Exception::class);
        $this->expectExceptionMessage('Unknown connection: missing');
        $this->manager->getConnection('missing');
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testReopeningANamedConnectionMakesItCurrent(): void
    {
        $other = $this->manager->openConnection(Doctrine_TestDatabase::connect(), 'other');
        $this->assertSame($other, $this->manager->getCurrentConnection());
        $reopened = $this->manager->openConnection(Doctrine_TestDatabase::connect(), 'main');
        $this->assertSame($this->conn, $reopened);
        $this->assertSame($reopened, $this->manager->getCurrentConnection());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testGetInstance(): void
    {
        $this->assertInstanceOf(Doctrine_Manager::class, Doctrine_Manager::getInstance());
    }
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testOpenConnection(): void
    {
        $this->assertInstanceOf(Doctrine_Connection::class, $this->connection);
    }
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testGetIterator(): void
    {
        $this->assertInstanceOf(ArrayIterator::class, $this->manager->getIterator());
    }
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testCount(): void
    {
        $this->assertTrue(is_int(count($this->manager)));
    }
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testGetCurrentConnection(): void
    {
        $this->assertTrue($this->manager->getCurrentConnection() === $this->connection);
    }
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testGetConnections(): void
    {
        $this->assertTrue(is_int(count($this->manager->getConnections())));
    }
    public function testClassifyTableize(): void
    {
        $name = 'Forum_Category';
        $this->assertEquals('forum__category', Doctrine_Inflector::tableize($name));
        $this->assertEquals(Doctrine_Inflector::classify(Doctrine_Inflector::tableize($name)), $name);
    }
    public function testDsnParser(): void
    {
        $mysql            = 'mysql://user:pass@localhost/dbname';
        $mysqlWithCharset = 'mysql://user:pass@localhost/dbname?charset=utf8';
        $sqlite           = 'sqlite:////full/unix/path/to/file.db';
        $sqlitewin        = 'sqlite:///c:/full/windows/path/to/file.db';
        $sqlitewin2       = 'sqlite:///D:\full\windows\path\to\file.db';

        $manager = Doctrine_Manager::getInstance();

        $res              = $manager->parseDsn($mysql);
        $expectedMysqlDsn = [
            'scheme'   => 'mysql',
            'host'     => 'localhost',
            'user'     => 'user',
            'pass'     => 'pass',
            'path'     => '/dbname',
            'dsn'      => 'mysql:host=localhost;dbname=dbname',
            'port'     => null,
            'query'    => null,
            'fragment' => null,
            'database' => 'dbname'];
        $this->assertEquals($expectedMysqlDsn, $res);

        $res              = $manager->parseDsn($mysqlWithCharset);
        $expectedMysqlDsn = [
            'scheme'   => 'mysql',
            'host'     => 'localhost',
            'user'     => 'user',
            'pass'     => 'pass',
            'path'     => '/dbname',
            'dsn'      => 'mysql:host=localhost;dbname=dbname;charset=utf8',
            'port'     => null,
            'query'    => null,
            'fragment' => null,
            'database' => 'dbname'];
        $this->assertEquals($expectedMysqlDsn, $res);

        $expectedDsn = [
            'scheme'   => 'sqlite',
            'host'     => null,
            'user'     => null,
            'pass'     => null,
            'path'     => '/full/unix/path/to/file.db',
            'dsn'      => 'sqlite:/full/unix/path/to/file.db',
            'port'     => null,
            'query'    => null,
            'fragment' => null,
            'database' => '/full/unix/path/to/file.db'];

        $res = $manager->parseDsn($sqlite);
        $this->assertEquals($expectedDsn, $res);

        $expectedDsn = [
            'scheme'   => 'sqlite',
            'host'     => null,
            'path'     => 'c:/full/windows/path/to/file.db',
            'dsn'      => 'sqlite:c:/full/windows/path/to/file.db',
            'port'     => null,
            'user'     => null,
            'pass'     => null,
            'query'    => null,
            'fragment' => null,
            'database' => 'c:/full/windows/path/to/file.db'];
        $res = $manager->parseDsn($sqlitewin);
        $this->assertEquals($expectedDsn, $res);

        $expectedDsn = [
            'scheme'   => 'sqlite',
            'host'     => null,
            'path'     => 'D:/full/windows/path/to/file.db',
            'dsn'      => 'sqlite:D:/full/windows/path/to/file.db',
            'port'     => null,
            'user'     => null,
            'pass'     => null,
            'query'    => null,
            'fragment' => null,
            'database' => 'D:/full/windows/path/to/file.db'];
        $res = $manager->parseDsn($sqlitewin2);
        $this->assertEquals($expectedDsn, $res);
    }

    public function testDsnParserRejectsMalformedDsns(): void
    {
        foreach (['mysql://localhost:65536/dbname', 'localhost/dbname', ''] as $dsn) {
            try {
                $this->manager->parseDsn($dsn);
                $this->fail('Expected an exception for invalid DSN: ' . $dsn);
            } catch (Doctrine_Manager_Exception $e) {
                $this->assertEquals('Could not parse dsn', $e->getMessage());
            }
        }
    }

    private function createTestDatabases(): void
    {
        $this->conn1_database = tempnam(sys_get_temp_dir(), 'doctrine1');
        $this->conn2_database = tempnam(sys_get_temp_dir(), 'doctrine2');
        unlink($this->conn1_database);
        unlink($this->conn2_database);
        $this->conn1 = Doctrine_Manager::connection('sqlite:///' . $this->conn1_database, 'doctrine1');
        $this->conn2 = Doctrine_Manager::connection('sqlite:///' . $this->conn2_database, 'doctrine2');
        $this->conn1->createDatabase();
        $this->conn2->createDatabase();
    }

    protected function tearDown(): void
    {
        foreach ([$this->conn1_database, $this->conn2_database] as $file) {
            if ($file && is_file($file)) {
                unlink($file);
            }
        }
    }

    public function testCreateDatabases(): void
    {
        // We need to know if we're under Windows or *NIX
        $this->createTestDatabases();
        $this->assertFileExists($this->conn1_database);
        $this->assertFileExists($this->conn2_database);
    }

    public function testDropDatabases(): void
    {
        $this->createTestDatabases();
        $this->conn1->dropDatabase();
        $this->conn2->dropDatabase();
        $this->assertFileDoesNotExist($this->conn1_database);
        $this->assertFileDoesNotExist($this->conn2_database);
    }

    public function testConnectionInformationDecoded(): void
    {
        $dsn = 'mysql://' . urlencode('test/t') . ':' . urlencode('p@ssword') . '@localhost/' . urlencode('db/name');

        $conn    = Doctrine_Manager::connection($dsn);
        $options = $conn->getOptions();

        $this->assertEquals('test/t', $options['username']);
        $this->assertEquals('p@ssword', $options['password']);
        $this->assertEquals('mysql:host=localhost;dbname=db/name', $options['dsn']);
    }
    public function prepareData(): void {}
    public function prepareTables(): void {}
}
