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
 * Doctrine_ForeignKeyTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_ForeignKeyTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('ClientModel', 'ClientToAddressModel', 'AddressModel');
        parent::prepareTables();
    }

    public function testExportingForeignKeysSupportsAssociationTables(): void
    {
        $this->conn->exec("INSERT INTO clients (id, short_name) VALUES (1, 'first'), (2, 'second')");
        $this->conn->exec("INSERT INTO addresses (id, address1, address2, city, state, zip)
            VALUES (1, 'Main', '', 'Denver', 'CO', '80202'), (2, 'Oak', '', 'Denver', 'CO', '80203')");
        $this->conn->exec('INSERT INTO clients_to_addresses (client_id, address_id) VALUES (1, 1), (1, 2), (2, 2)');
        $this->assertSame(array(1, 2), $this->conn->fetchColumn(
            'SELECT address_id FROM clients_to_addresses WHERE client_id = 1 ORDER BY address_id'
        ));

        if ($this->conn instanceof Doctrine_Connection_Mysql) {
            $this->conn->exec('DELETE FROM addresses WHERE id = 1');
            $this->conn->exec('DELETE FROM clients WHERE id = 2');
            $this->assertSame(
                array(array('client_id' => 1, 'address_id' => 2)),
                $this->conn->fetchAll('SELECT client_id, address_id FROM clients_to_addresses')
            );

            $sql = $this->conn->export->exportClassesSql($this->tables);
            $this->assertSame(array(
                'CREATE TABLE clients_to_addresses (client_id INT UNSIGNED, address_id BIGINT, PRIMARY KEY(client_id, address_id)) ENGINE = INNODB',
                'CREATE TABLE clients (id INT UNSIGNED NOT NULL AUTO_INCREMENT, short_name VARCHAR(32) NOT NULL UNIQUE, PRIMARY KEY(id)) ENGINE = INNODB',
                'CREATE TABLE addresses (id BIGINT AUTO_INCREMENT, address1 VARCHAR(255) NOT NULL, address2 VARCHAR(255) NOT NULL, city VARCHAR(255) NOT NULL, state VARCHAR(10) NOT NULL, zip VARCHAR(15) NOT NULL, PRIMARY KEY(id)) ENGINE = INNODB',
                'ALTER TABLE clients_to_addresses ADD CONSTRAINT clients_to_addresses_client_id_clients_id FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE',
                'ALTER TABLE clients_to_addresses ADD CONSTRAINT clients_to_addresses_address_id_addresses_id FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE CASCADE',
            ), $sql);
        }
    }
}
