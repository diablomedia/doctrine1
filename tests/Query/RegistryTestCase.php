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
 * Doctrine_Query_RegistryTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('query')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Query_RegistryTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity');

        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->objTable->create(array('name' => 'Ada'))->save();
        $this->objTable->create(array('name' => 'Ben'))->save();
    }

    public function testAddingQueries(): void
    {
        $registry = new Doctrine_Query_Registry();

        $registry->add('all-users', 'SELECT u.* FROM User u');

        $this->assertEquals('SELECT u.* FROM User u', $registry->get('all-users')->getDql());
        $rows = $registry->get('all-users')->fetchArray();
        self::assertIsArray($rows);
        $this->assertEqualsCanonicalizing(array('Ada', 'Ben'), array_column($rows, 'name'));
    }

    public function testAddingQueriesWithNamespaces(): void
    {
        $registry = new Doctrine_Query_Registry();

        $registry->add('User/all', 'SELECT u.* FROM User u');

        $this->assertEquals('SELECT u.* FROM User u', $registry->get('all', 'User')->getDql());

        $previous = $this->manager->getQueryRegistry();
        $this->manager->setQueryRegistry($registry);
        try {
            $rows = $this->objTable->execute('all')->toArray();
            $this->assertEqualsCanonicalizing(array('Ada', 'Ben'), array_column($rows, 'name'));
        } finally {
            $this->manager->setQueryRegistry($previous);
        }
    }

    public function testStoredQueryIsIndependentOfTheOriginalAndEarlierLookups(): void
    {
        $registry = new Doctrine_Query_Registry();
        $query    = $this->query->from('User u')->where('u.id > ?', 0)->orderBy('u.id');
        $registry->add('User/active', $query);
        $query->andWhere('u.id = ?', 1);

        $first = $registry->get('active', 'User')->andWhere('u.id = ?', 2);
        $this->assertSame(array('Ben'), Doctrine_TestDatabase::resultColumn($first->fetchArray(), 'name'));
        $this->assertSame(array('Ada'), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'name'));
        $this->assertSame(array('Ada', 'Ben'), Doctrine_TestDatabase::resultColumn($registry->get('active', 'User')->fetchArray(), 'name'));
    }

    public function testRegisteredQueryRebindsParametersForCountsAndResults(): void
    {
        $registry = new Doctrine_Query_Registry();
        $registry->add('User/range', 'FROM User u WHERE u.id >= ? AND u.id < ? ORDER BY u.id');
        $query = $registry->get('range', 'User');

        $this->assertSame(2, $query->count(array(1, 3)));
        $this->assertSame(array('Ada', 'Ben'), Doctrine_TestDatabase::resultColumn($query->fetchArray(array(1, 3)), 'name'));
        $this->assertSame(1, $query->count(array(2, 3)));
        $this->assertSame(array('Ben'), Doctrine_TestDatabase::resultColumn($query->fetchArray(array(2, 3)), 'name'));
    }
}
