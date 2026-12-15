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
 * Doctrine_UnitTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
abstract class Doctrine_UnitTestCase extends PHPUnit\Framework\TestCase
{
    // Minimum schema required by the default prepareData() fixture.
    protected const USER_TABLES = ['Email', 'Entity', 'Phonenumber', 'Groupuser'];

    protected const MOCK_DRIVER = null;
    protected const MODULE      = null;

    private string $workingDirectory;
    private ?string $fixtureDirectory = null;
    /** @var Doctrine_Query */
    protected $query;
    /** @var Doctrine_Manager */
    protected $manager;
    /** @var Doctrine_Connection */
    protected $connection;
    /** @var Doctrine_Table */
    protected $objTable;
    /** @var PDO|Doctrine_Adapter_Mock */
    protected $dbh;
    /** @var Doctrine_EventListener_Interface */
    protected $listener;
    /** @var Doctrine_Import */
    protected $import;
    /** @var Doctrine_Sequence */
    protected $sequence;
    /** @var Doctrine_Connection_Exception */
    protected $exc;

    /** @var Doctrine_Collection */
    protected $users;
    /** @var array */
    protected $tables = [];
    /** @var Doctrine_Connection_UnitOfWork */
    protected $unitOfWork;

    /**
     * @var Doctrine_Connection
     */
    protected $conn;
    /** @var Doctrine_Adapter_Mock */
    protected $adapter;
    /** @var Doctrine_Export */
    protected $export;
    /** @var Doctrine_Expression_Driver */
    protected $expr;
    /** @var Doctrine_DataDict_Mysql|Doctrine_DataDict_Mssql|Doctrine_DataDict_Oracle|Doctrine_DataDict_Pgsql|Doctrine_DataDict_Sqlite */
    protected $dataDict;
    /** @var Doctrine_Transaction */
    protected $transaction;

    #[PHPUnit\Framework\Attributes\Before]
    protected function enterTestDirectory(): void
    {
        $this->workingDirectory = getcwd() ?: throw new RuntimeException('Cannot determine the test working directory.');
        chdir(dirname(__DIR__));
    }

    protected function fixtureDirectory(): string
    {
        if ($this->fixtureDirectory === null) {
            $directory = sys_get_temp_dir() . '/doctrine-fixtures-' . bin2hex(random_bytes(8));
            if (!mkdir($directory, 0o700)) {
                throw new RuntimeException('Could not create fixture directory ' . $directory);
            }
            $this->fixtureDirectory = $directory;
        }

        return $this->fixtureDirectory;
    }

    protected function readFixture(string $path): string
    {
        $contents = file_get_contents($path);
        self::assertIsString($contents, "Could not read fixture $path");

        return $contents;
    }

    protected function writeYamlFixture(string $yaml): string
    {
        $file = $this->fixtureDirectory() . '/test.yml';
        file_put_contents($file, $yaml);

        return $file;
    }

    #[PHPUnit\Framework\Attributes\After]
    protected function removeFixtures(): void
    {
        if ($this->fixtureDirectory !== null) {
            Doctrine_Lib::removeDirectories($this->fixtureDirectory);
        }
    }

    private function isDatabaseTest(): bool
    {
        $groups = $this->groups();
        if ($groups !== []) {
            return in_array('database', $groups, true);
        }

        // PHPUnit recreates isolated tests without the groups assigned during discovery.
        $class = new ReflectionClass($this);
        foreach ([$class, $class->getMethod($this->name())] as $target) {
            foreach ($target->getAttributes(PHPUnit\Framework\Attributes\Group::class) as $group) {
                if ($group->newInstance()->name() === 'database') {
                    return true;
                }
            }
        }

        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = Doctrine_Manager::getInstance();
        $this->manager->setAttribute(Doctrine_Core::ATTR_EXPORT, Doctrine_Core::EXPORT_ALL);
        // Let Composer resolve custom table classes before getTable() caches a fallback.
        $this->manager->setAttribute(Doctrine_Core::ATTR_AUTOLOAD_TABLE_CLASSES, true);

        $this->tables = array_merge($this->tables, self::USER_TABLES);

        if (static::MOCK_DRIVER === null) {
            $this->dbh = Doctrine_TestDatabase::connect($this->isDatabaseTest() ? Doctrine_TestDatabase::driver() : 'sqlite');
        } else {
            $this->dbh = $this->adapter = new Doctrine_Adapter_Mock(static::MOCK_DRIVER);
            $exception = 'Doctrine_Connection_' . static::MOCK_DRIVER . '_Exception';
            $exception = new $exception();
            self::assertInstanceOf(Doctrine_Connection_Exception::class, $exception);
            $this->exc = $exception;
        }

        $this->conn     = $this->connection = $this->manager->openConnection($this->dbh, static::MOCK_DRIVER ?? 'main');
        $this->listener = new Doctrine_EventListener();
        $this->manager->setAttribute(Doctrine_Core::ATTR_LISTENER, $this->listener);
        if (static::MODULE !== null) {
            $module        = static::MODULE;
            $this->$module = $this->connection->$module;
        }
        $this->unitOfWork = $this->connection->unitOfWork;
        $this->connection->setListener(new Doctrine_EventListener());
        $this->query = new Doctrine_Query($this->connection);

        if (static::MOCK_DRIVER === null) {
            $this->prepareTables();
            $this->prepareData();
            foreach ($this->tables as $name) {
                $this->connection->getTable($name)->clear();
            }
            $this->objTable?->clear();
        }

        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_SET, false);
        $this->conn->setAttribute(Doctrine_Core::ATTR_USE_NATIVE_ENUM, false);
    }

    public function prepareTables(): void
    {
        Doctrine_TestDatabase::prepareTables($this->conn, $this->tables);
        $this->objTable = $this->connection->getTable('User');
    }

    public function prepareData(): void
    {
        $groups = new Doctrine_Collection($this->connection->getTable('Group'));

        $groups[0]->name = 'Drama Actors';

        $groups[1]->name = 'Quality Actors';

        $groups[2]->name                          = 'Action Actors';
        $groups[2]['Phonenumber'][0]->phonenumber = '123 123';
        $groups->save();

        $users = new Doctrine_Collection('User');

        $users[0]->name                          = 'zYne';
        $users[0]['Email']->address              = 'zYne@example.com';
        $users[0]['Phonenumber'][0]->phonenumber = '123 123';

        $users[1]->name                          = 'Arnold Schwarzenegger';
        $users[1]->Email->address                = 'arnold@example.com';
        $users[1]['Phonenumber'][0]->phonenumber = '123 123';
        $users[1]['Phonenumber'][1]->phonenumber = '456 456';
        $users[1]->Phonenumber[2]->phonenumber   = '789 789';
        $users[1]->Group[0]                      = $groups[2];

        $users[2]->name                        = 'Michael Caine';
        $users[2]->Email->address              = 'caine@example.com';
        $users[2]->Phonenumber[0]->phonenumber = '123 123';

        $users[3]->name                        = 'Takeshi Kitano';
        $users[3]->Email->address              = 'kitano@example.com';
        $users[3]->Phonenumber[0]->phonenumber = '111 222 333';

        $users[4]->name                          = 'Sylvester Stallone';
        $users[4]->Email->address                = 'stallone@example.com';
        $users[4]->Phonenumber[0]->phonenumber   = '111 555 333';
        $users[4]['Phonenumber'][1]->phonenumber = '123 213';
        $users[4]['Phonenumber'][2]->phonenumber = '444 555';

        $users[5]->name                        = 'Kurt Russell';
        $users[5]->Email->address              = 'russell@example.com';
        $users[5]->Phonenumber[0]->phonenumber = '111 222 333';

        $users[6]->name                          = 'Jean Reno';
        $users[6]->Email->address                = 'reno@example.com';
        $users[6]->Phonenumber[0]->phonenumber   = '111 222 333';
        $users[6]['Phonenumber'][1]->phonenumber = '222 123';
        $users[6]['Phonenumber'][2]->phonenumber = '123 456';

        $users[7]->name                        = 'Edward Furlong';
        $users[7]->Email->address              = 'furlong@example.com';
        $users[7]->Phonenumber[0]->phonenumber = '111 567 333';

        $this->users = $users;
        $this->users->save();
    }

    public function getConnection(): Doctrine_Connection
    {
        return $this->connection;
    }

    public function assertDeclarationType(string $type, string|array $type2): void
    {
        $dec = $this->getDeclaration($type);

        if (! is_array($type2)) {
            $type2 = [$type2];
        }

        $this->assertEquals($type2, $dec['type']);
    }

    public function getDeclaration(string $type): array
    {
        return $this->dataDict->getPortableDeclaration(['type' => $type, 'name' => 'colname', 'length' => 1, 'fixed' => true]);
    }

    #[PHPUnit\Framework\Attributes\After]
    protected function resetManager(): void
    {
        chdir($this->workingDirectory);
        // A failed table lookup can leave an incomplete table without a repository.
        $this->connection?->evictTables();
        Doctrine_Manager::resetInstance();
    }
}
