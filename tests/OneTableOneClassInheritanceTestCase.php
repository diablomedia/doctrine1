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
 * Doctrine_OneTableOneClassInheritanceTestCase
 *
 * @package     Doctrine
 * @author      Bjarte Stien Karlsen <bjartka@pvv.ntnu.no>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_OneTableOneClassInheritanceTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array();
        parent::prepareTables();
    }

    public function testTableExporting(): void
    {
        $sql = $this->conn->export->exportClassesSql(array('ConcreteInheritanceTestParent',
                                                           'ConcreteInheritanceTestChild'));
        $expected = $this->conn instanceof Doctrine_Connection_Mysql ? array(
            'CREATE TABLE concrete_inheritance_test_parent (id BIGINT AUTO_INCREMENT, name TEXT, PRIMARY KEY(id)) ENGINE = INNODB',
            'CREATE TABLE concrete_inheritance_test_child (id BIGINT AUTO_INCREMENT, age BIGINT, name TEXT, PRIMARY KEY(id)) ENGINE = INNODB',
        ) : array(
            'CREATE TABLE concrete_inheritance_test_parent (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)',
            'CREATE TABLE concrete_inheritance_test_child (id INTEGER PRIMARY KEY AUTOINCREMENT, age INTEGER, name TEXT)',
        );
        $this->assertSame($expected, array_slice($sql, 0, count($expected)));
    }

    public function testExportedTablesStoreParentAndChildRecordsIndependently(): void
    {
        $sql = $this->conn->export->exportClassesSql(array('ConcreteInheritanceTestParent', 'ConcreteInheritanceTestChild'));
        foreach ($sql as $statement) {
            $this->conn->exec($statement);
        }

        $parent       = new ConcreteInheritanceTestParent();
        $parent->name = 'Parent';
        $parent->save();

        $child       = new ConcreteInheritanceTestChild();
        $child->name = 'Child';
        $child->age  = 12;
        $child->save();
        $this->conn->clear();

        $this->assertSame(array('Parent'), $this->conn->fetchColumn('SELECT name FROM concrete_inheritance_test_parent'));
        $this->assertSame(array('Child'), $this->conn->fetchColumn('SELECT name FROM concrete_inheritance_test_child'));
        $reloaded = $child->getTable()->find($child->id);
        self::assertInstanceOf(ConcreteInheritanceTestChild::class, $reloaded);
        $this->assertSame(12, $reloaded->age);
    }
}
