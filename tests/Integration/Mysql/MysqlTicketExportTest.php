<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

// Reuse the models from the SQL-generation regressions, including when run by file.
require_once __DIR__ . '/../../Ticket/950TestCase.php';
require_once __DIR__ . '/../../Ticket/963TestCase.php';
require_once __DIR__ . '/../../Ticket/1123TestCase.php';
require_once __DIR__ . '/../../Ticket/1160TestCase.php';
require_once __DIR__ . '/../../Ticket/1604TestCase.php';
require_once __DIR__ . '/../../Ticket/DC101TestCase.php';

#[Group('database')]
#[Group('tickets')]
#[Group('export')]
final class MysqlTicketExportTest extends TestCase
{
    private Doctrine_Connection_Mysql $conn;

    protected function setUp(): void
    {
        $conn = Doctrine_Manager::connection(Doctrine_TestDatabase::connect('mysql'));
        self::assertInstanceOf(Doctrine_Connection_Mysql::class, $conn);
        $this->conn = $conn;
        $this->conn->setAttribute(Doctrine_Core::ATTR_EXPORT, Doctrine_Core::EXPORT_ALL);
    }

    protected function tearDown(): void
    {
        Doctrine_Manager::resetInstance();
    }

    public function testForeignKeyCanReferenceANonPrimaryCountryCode(): void
    {
        // Modern MySQL requires a unique key on the referenced column.
        // #477: Resolve the relation first so automatic indexing cannot replace the unique key.
        $this->conn->getTable('Ticket_950_AdresseRecord')->getRelation('Country');
        $country = $this->conn->getTable('Ticket_950_CountryRecord');
        $country->addIndex('iso', array('type' => 'unique', 'fields' => array('iso')));
        Doctrine_TestDatabase::prepareTables($this->conn, array('Ticket_950_AdresseRecord', 'Ticket_950_CountryRecord'));
        self::assertSame(
            array(array('table' => 'country_record', 'local' => 'pays', 'foreign' => 'iso')),
            $this->conn->import->listTableRelations('adresse_record')
        );
    }

    public function testSharedPrimaryKeyCascadesOnDelete(): void
    {
        Doctrine_TestDatabase::prepareTables($this->conn, array('Ticket_963_User', 'Ticket_963_Email'));
        $this->conn->exec('INSERT INTO ticket_963__user (id) VALUES (1), (2)');
        $this->conn->exec('INSERT INTO ticket_963__email (user_id) VALUES (1), (2)');
        $this->conn->exec('DELETE FROM ticket_963__user WHERE id = 1');
        self::assertSame(array(2), $this->conn->fetchColumn('SELECT user_id FROM ticket_963__email'));
    }

    public function testSelfReferenceCascadesInBothDirections(): void
    {
        Doctrine_TestDatabase::prepareTables($this->conn, array('Ticket_1123_User', 'Ticket_1123_UserReference'));
        $this->conn->exec('INSERT INTO ticket_1123__user (id) VALUES (1), (2), (3)');
        $this->conn->exec('INSERT INTO ticket_1123__user_reference (user1, user2) VALUES (1, 2), (2, 3), (1, 3)');
        $this->conn->exec('DELETE FROM ticket_1123__user WHERE id = 2');
        self::assertSame(
            array(array('user1' => 1, 'user2' => 3)),
            $this->conn->fetchAll('SELECT user1, user2 FROM ticket_1123__user_reference')
        );
    }

    public function testTableOptionsSetTheCollationAndEngine(): void
    {
        Doctrine_TestDatabase::prepareTables($this->conn, array('Ticket_1160_Test'));
        $status = $this->conn->fetchRow("SHOW TABLE STATUS WHERE Name = 'ticket_1160__test'");
        self::assertSame('MyISAM', $status['Engine']);
        self::assertSame('latin1_german2_ci', $status['Collation']);
    }

    public function testAliasedForeignKeyUsesThePhysicalColumn(): void
    {
        Doctrine_TestDatabase::prepareTables($this->conn, array('Ticket_1604_User', 'Ticket_1604_EmailAdresses'));
        self::assertSame(
            array(array('table' => 'ticket_1604__user', 'local' => 'user_id', 'foreign' => 'id')),
            $this->conn->import->listTableRelations('ticket_1604__email_adresses')
        );
    }

    public function testExplicitForeignKeyNameCanBeUsedToDropTheConstraint(): void
    {
        Doctrine_TestDatabase::prepareTables($this->conn, array('Ticket_DC101_User', 'Ticket_DC101_Profile'));
        $this->conn->export->dropForeignKey('ticket__d_c101__profile', 'user_id_fk');
        self::assertSame(array(), $this->conn->import->listTableRelations('ticket__d_c101__profile'));
    }

    public function testApostropheInColumnCommentRoundTrips(): void
    {
        Doctrine_TestDatabase::prepareTables($this->conn, array());
        $comment = "This comment isn't breaking";
        $this->conn->export->createTable('mytable', array(
            'name' => array('type' => 'string', 'length' => 255, 'comment' => $comment),
        ));
        $column = $this->conn->fetchRow('SHOW FULL COLUMNS FROM mytable');
        self::assertSame($comment, $column['Comment']);
    }
}
