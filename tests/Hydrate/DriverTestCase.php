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
 * Doctrine_Hydrate_DriverTestCase
 *
 * @package     Doctrine
 * @author      Jonathan H. Wage <jonwage@gmail.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.1
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
class Doctrine_Hydrate_DriverTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testCustomHydrator(): void
    {
        Doctrine_Manager::getInstance()
            ->registerHydrator('MyHydrator', 'MyHydrator');

        $result = Doctrine_Core::getTable('User')
            ->createQuery('u')
            ->execute(array(), 'MyHydrator');

        $this->assertEquals('MY_HYDRATOR', $result);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testCustomHydratorUsingClassInstance(): void
    {
        $hydrator = new MyHydrator();
        Doctrine_Manager::getInstance()
            ->registerHydrator('MyHydrator', $hydrator);

        $table  = Doctrine_Core::getTable('User');
        $query  = $table->createQuery('u');
        $result = $query->execute(array(), 'MyHydrator');

        $this->assertEquals('MY_HYDRATOR', $result);
        $this->assertSame($table, $hydrator->getRootComponent());
        $this->assertSame($query->getTableAliasMap(), $hydrator->_tableAliases);
        $this->assertSame('MyHydrator', $hydrator->_hydrationMode);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSimpleColumnsAndScalarAggregatesBypassTableConversion(): void
    {
        $table = $this->getMockBuilder(Doctrine_Table::class)
            ->setConstructorArgs(['ColumnAliasTest', $this->conn, true])
            ->onlyMethods(['prepareValue'])
            ->getMock();
        $table->expects($this->never())->method('prepareValue');
        $components = ['c' => ['table' => $table, 'agg' => ['total']]];
        $aliases = ['c' => 'c'];
        $scalar = new Doctrine_Hydrator_ScalarDriver($components, $aliases, Doctrine_Core::HYDRATE_SCALAR);
        $array = new Doctrine_Hydrator_ArrayDriver($components, $aliases, Doctrine_Core::HYDRATE_ARRAY);
        $sql = "SELECT '001' AS c__column1, 42 AS c__column2";

        $this->assertSame(
            [['c_alias1' => '001', 'c_alias2' => 42, 'c_total' => 7]],
            $scalar->hydrateResultSet($this->conn->execute($sql . ', 7 AS c__0'))
        );
        $this->assertSame([['alias1' => '001', 'alias2' => 42]], $array->hydrateResultSet($this->conn->execute($sql)));
    }

    public function testCustomHydratorConstructor(): void
    {
        $queryComponents = array('queryComponents');
        $tableAliases    = array('tableAliases');
        $hydrationMode   = array('hydrationMode');

        $hydrator = new MyHydrator($queryComponents, $tableAliases, $hydrationMode);

        $this->assertEquals($queryComponents, $hydrator->_queryComponents);
        $this->assertEquals($tableAliases, $hydrator->_tableAliases);
        $this->assertEquals($hydrationMode, $hydrator->_hydrationMode);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testCustomHydratorUsingClassInstanceExceptingException(): void
    {
        $hydrator = new StdClass();
        Doctrine_Manager::getInstance()
            ->registerHydrator('MyHydrator', $hydrator);

        $this->expectException(Doctrine_Hydrator_Exception::class);
        $this->expectExceptionMessage('Invalid hydration class specified: stdClass');
        Doctrine_Core::getTable('User')->createQuery('u')->execute([], 'MyHydrator');
    }
}

class MyHydrator extends Doctrine_Hydrator_Abstract
{
    public $_queryComponents;
    public $_tableAliases;
    public $_hydrationMode;

    public function hydrateResultSet($stmt)
    {
        return 'MY_HYDRATOR';
    }
}
