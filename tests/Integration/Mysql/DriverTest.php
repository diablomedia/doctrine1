<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class DriverTest extends TestCase
{
    private Doctrine_Connection_Mysql $conn;

    protected function setUp(): void
    {
        $conn = Doctrine_Manager::connection(Doctrine_TestDatabase::connect('mysql'));
        self::assertInstanceOf(Doctrine_Connection_Mysql::class, $conn);
        $this->conn = $conn;

        // Each connection owns its fixtures, even when a test fails mid-transaction.
        $this->conn->exec('CREATE TEMPORARY TABLE mysql_user (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::resetInstance();
    }

    public function testRecordLifecycleRoundTripsUnicodeAndGeneratedIds(): void
    {
        $user       = new MysqlUser();
        $user->name = "O'Neil 🐬";
        $user->save();
        $id = $user->id;
        self::assertGreaterThan(0, $id);
        $this->conn->clear();

        $loaded = $this->conn->getTable('MysqlUser')->find($id);
        self::assertInstanceOf(MysqlUser::class, $loaded);
        self::assertSame("O'Neil 🐬", $loaded->name);
        $loaded->name = '007';
        $loaded->save();
        self::assertSame('007', $this->conn->fetchOne('SELECT name FROM mysql_user WHERE id = :id', array('id' => $id)));
        $loaded->delete();
        self::assertSame(0, (int) $this->conn->fetchOne('SELECT COUNT(*) FROM mysql_user'));
    }

    public function testHavingBindsAnIntegerAndCountsTheMatchingGroups(): void
    {
        $this->conn->exec('CREATE TEMPORARY TABLE account (
            id INT AUTO_INCREMENT PRIMARY KEY,
            entity_id INT NOT NULL,
            amount INT NOT NULL
        ) ENGINE=InnoDB');
        $this->conn->getTable('MysqlUser')->hasMany('Account as Accounts', array('local' => 'id', 'foreign' => 'entity_id'));
        $this->conn->exec("INSERT INTO mysql_user (id, name) VALUES (1, 'Ada'), (2, 'Ben')");
        $this->conn->exec('INSERT INTO account (entity_id, amount) VALUES (1, 10), (1, 20), (2, 30)');

        $query = Doctrine_Query::create($this->conn)
            ->select('u.name, COUNT(a.id) AS total')
            ->from('MysqlUser u')
            ->innerJoin('u.Accounts a')
            ->groupBy('u.id')
            ->having('COUNT(a.id) > ?', 1);

        self::assertSame(1, $query->count());
        $rows = $query->fetchArray();
        self::assertIsArray($rows);
        self::assertSame(array('Ada'), array_column($rows, 'name'));
        self::assertSame(2, (int) $rows[0]['total']);
    }

    public function testImportedEnumAndSetPreserveMemberOrderAndQuotes(): void
    {
        $this->conn->exec("CREATE TEMPORARY TABLE mysql_choices (
            status_code ENUM('new', 'in progress', 'won''t fix') NOT NULL DEFAULT 'new',
            labels SET('red', 'blue', 'green')
        )");
        $columns = $this->conn->import->listTableColumns('mysql_choices');
        self::assertSame('enum', $columns['status_code']['type']);
        self::assertSame(array('new', 'in progress', "won't fix"), $columns['status_code']['values']);
        self::assertSame('new', $columns['status_code']['default']);
        self::assertSame(11, $columns['status_code']['length']);
        self::assertSame('set', $columns['labels']['type']);
        self::assertSame(array('red', 'blue', 'green'), $columns['labels']['values']);
        self::assertSame(strlen('red,blue,green'), $columns['labels']['length']);
    }

    public function testImportedSingleCharacterFlagsUseColumnNameHints(): void
    {
        $this->conn->exec("CREATE TEMPORARY TABLE mysql_flags (
            is_active CHAR(1), tag CHAR(1), has_stock ENUM('y', 'n'), status_code ENUM('y', 'n')
        )");
        $columns = $this->conn->import->listTableColumns('mysql_flags');
        self::assertSame('boolean', $columns['is_active']['type']);
        self::assertSame('string', $columns['tag']['type']);
        self::assertTrue($columns['tag']['fixed']);
        self::assertSame('boolean', $columns['has_stock']['type']);
        self::assertSame('enum', $columns['status_code']['type']);
    }

    public function testImportedNumericColumnsKeepPrecisionAndSignedness(): void
    {
        $this->conn->exec('CREATE TEMPORARY TABLE mysql_amounts (
            quantity MEDIUMINT UNSIGNED, balance DECIMAL(12, 4), flags BIT(6)
        )');
        $columns = $this->conn->import->listTableColumns('mysql_amounts');
        self::assertTrue($columns['quantity']['unsigned']);
        self::assertSame(3, $columns['quantity']['length']);
        self::assertFalse($columns['balance']['unsigned']);
        self::assertSame(12, $columns['balance']['length']);
        self::assertSame(4, (int) $columns['balance']['scale']);
        self::assertSame('bit', $columns['flags']['type']);
        self::assertSame(6, $columns['flags']['length']);
    }

    public function testImportedBinaryAndSpatialColumnsMapToBlobs(): void
    {
        $this->conn->exec('CREATE TEMPORARY TABLE mysql_binary (
            digest BINARY(16), payload VARBINARY(255), location POINT, shape GEOMETRY
        )');
        $columns = $this->conn->import->listTableColumns('mysql_binary');
        foreach (array('digest', 'payload', 'location', 'shape') as $name) {
            self::assertSame('blob', $columns[$name]['type']);
            self::assertNull($columns[$name]['length']);
        }
    }

    public function testIsolationLevelChangesAreVisibleOnTheSession(): void
    {
        $transaction = $this->conn->transaction;
        foreach (array('READ UNCOMMITTED', 'READ COMMITTED', 'REPEATABLE READ', 'SERIALIZABLE') as $level) {
            $transaction->setIsolation($level);
            self::assertSame($level, str_replace('-', ' ', $transaction->getIsolation()));
        }
    }

    public function testCommittingAnOutermostSavepointEndsTheTransaction(): void
    {
        $this->conn->beginTransaction('checkpoint');
        self::assertTrue($this->conn->getDbh()->inTransaction());
        $this->conn->exec('INSERT INTO mysql_user (name) VALUES (?)', array('Ada'));
        $this->conn->commit('checkpoint');

        self::assertSame(0, $this->conn->getTransactionLevel());
        self::assertFalse($this->conn->getDbh()->inTransaction());
        self::assertSame(array('Ada'), $this->conn->fetchColumn('SELECT name FROM mysql_user'));
    }

    public function testReleasingASavepointDoesNotCommitTheOuterTransaction(): void
    {
        $this->conn->beginTransaction();
        $this->conn->beginTransaction('checkpoint');
        $this->conn->exec('INSERT INTO mysql_user (name) VALUES (?)', array('Ada'));
        $this->conn->commit('checkpoint');
        self::assertSame('Ada', $this->conn->fetchOne('SELECT name FROM mysql_user'));

        $this->conn->rollback();
        self::assertSame(0, (int) $this->conn->fetchOne('SELECT COUNT(*) FROM mysql_user'));
    }

    public function testDuplicateKeyIsTranslatedToAPortableError(): void
    {
        $sql = 'INSERT INTO mysql_user (name) VALUES (?)';
        $this->conn->exec($sql, array('Ada'));
        try {
            $this->conn->exec($sql, array('Ada'));
            self::fail('Expected the unique constraint to reject the second insert.');
        } catch (Doctrine_Connection_Mysql_Exception $error) {
            self::assertSame(Doctrine_Core::ERR_ALREADY_EXISTS, $error->getPortableCode());
        }
    }
}
