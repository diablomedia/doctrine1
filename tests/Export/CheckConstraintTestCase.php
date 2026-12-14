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
 * Doctrine_Export_CheckConstraintTestCase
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
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Export_CheckConstraintTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('CheckConstraintTest');
        parent::prepareTables();
    }

    public function testCheckConstraints(): void
    {
        if ($this->conn instanceof Doctrine_Connection_Mysql) {
            // MySQL createTableSql() omits checks (#478). Exercise the declarations separately.
            $schema      = $this->conn->getTable('CheckConstraintTest')->getExportableFormat();
            $definitions = array_merge($schema['columns'], $schema['options']['checks']);
            $checks      = $this->conn->export->getCheckDeclaration($definitions);
            $this->conn->exec('ALTER TABLE check_constraint_test ADD ' . str_replace(', CHECK', ', ADD CHECK', $checks));
        } else {
            $sql = $this->conn->export->exportClassesSql($this->tables);
            $this->assertEquals('CREATE TABLE check_constraint_test (id INTEGER PRIMARY KEY AUTOINCREMENT, price DECIMAL(6,2), discounted_price DECIMAL(6,2), CHECK (price >= 100), CHECK (price <= 5000), CHECK (price > discounted_price))', $sql[0]);
        }

        $this->conn->exec('INSERT INTO check_constraint_test (price, discounted_price) VALUES (100, 90), (5000, 4999)');
        foreach (array(array(99, 90), array(5001, 4999), array(150, 150)) as $prices) {
            try {
                $this->conn->exec('INSERT INTO check_constraint_test (price, discounted_price) VALUES (?, ?)', $prices);
                $this->fail('Expected a CHECK constraint violation for ' . implode(', ', $prices));
            } catch (Doctrine_Connection_Exception $e) {
                $this->assertStringContainsStringIgnoringCase('check constraint', $e->getMessage());
            }
        }
        $this->assertSame(2, (int) $this->conn->fetchOne('SELECT COUNT(*) FROM check_constraint_test'));
    }
}
