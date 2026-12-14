<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class DriverTest extends TestCase
{
    private Doctrine_Connection_Mysql $conn;

    protected function setUp(): void
    {
        $this->conn = Doctrine_Manager::connection(Doctrine_TestDatabase::connect('mysql'));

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
        $user = new MysqlUser();
        $user->name = "O'Neil 🐬";
        $user->save();
        $id = $user->id;
        self::assertGreaterThan(0, $id);
        $this->conn->clear();

        $loaded = $this->conn->getTable('MysqlUser')->find($id);
        self::assertSame("O'Neil 🐬", $loaded->name);
        $loaded->name = '007';
        $loaded->save();
        self::assertSame('007', $this->conn->fetchOne('SELECT name FROM mysql_user WHERE id = :id', ['id' => $id]));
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
        $this->conn->getTable('MysqlUser')->hasMany('Account as Accounts', ['local' => 'id', 'foreign' => 'entity_id']);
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
        self::assertSame(['Ada'], array_column($rows, 'name'));
        self::assertSame(2, (int) $rows[0]['total']);
    }

    public function testReleasingASavepointDoesNotCommitTheOuterTransaction(): void
    {
        $this->conn->beginTransaction();
        $this->conn->beginTransaction('checkpoint');
        $this->conn->exec('INSERT INTO mysql_user (name) VALUES (?)', ['Ada']);
        $this->conn->commit('checkpoint');
        self::assertSame('Ada', $this->conn->fetchOne('SELECT name FROM mysql_user'));

        $this->conn->rollback();
        self::assertSame(0, (int) $this->conn->fetchOne('SELECT COUNT(*) FROM mysql_user'));
    }

    public function testDuplicateKeyIsTranslatedToAPortableError(): void
    {
        $sql = 'INSERT INTO mysql_user (name) VALUES (?)';
        $this->conn->exec($sql, ['Ada']);
        try {
            $this->conn->exec($sql, ['Ada']);
            self::fail('Expected the unique constraint to reject the second insert.');
        } catch (Doctrine_Connection_Mysql_Exception $error) {
            self::assertSame(Doctrine_Core::ERR_ALREADY_EXISTS, $error->getPortableCode());
        }
    }
}
