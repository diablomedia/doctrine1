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
 * Doctrine_Query_OrderbyTestCase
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
class Doctrine_Query_OrderbyTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Phonenumber');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        foreach (array('Clara' => 1, 'Ada' => 2, 'Ben' => 0, 'Dan' => 1) as $name => $count) {
            $user            = new User();
            $user->name      = $name;
            $user->loginname = $name === 'Ben' ? 'Zed' : null;
            for ($i = 0; $i < $count; ++$i) {
                $user->Phonenumber[$i]->phonenumber = '555-000' . $i;
            }
            $user->save();
        }
    }

    public function testOrderByRandomIsSupported(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name, RANDOM() rand')
          ->from('User u')
          ->orderby('rand DESC');

        $random = $this->conn->expression->random();
        $this->assertSame("SELECT e.id AS e__id, e.name AS e__name, $random AS e__0 FROM entity e WHERE (e.type = 0) ORDER BY e__0 DESC", $q->getSqlQuery());
        $rows = $q->fetchArray();
        self::assertIsArray($rows);
        $this->assertEqualsCanonicalizing(array('Clara', 'Ada', 'Ben', 'Dan'), array_column($rows, 'name'));
        $values = array_column($rows, 'rand');
        $this->assertCount(4, $values);
        $sorted = $values;
        rsort($sorted, SORT_NUMERIC);
        $this->assertSame($sorted, $values);
    }

    public function testOrderByAggregateValueIsSupported(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name, COUNT(p.phonenumber) count')
          ->from('User u')
          ->leftJoin('u.Phonenumber p')
          ->orderby('count DESC');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, COUNT(p.phonenumber) AS p__0 FROM entity e LEFT JOIN phonenumber p ON e.id = p.entity_id WHERE (e.type = 0) ORDER BY p__0 DESC', $q->getSqlQuery());
        $rows = $q->groupBy('u.id, u.name')->addOrderBy('u.name ASC')->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Ada', 'Clara', 'Dan', 'Ben'), array_column($rows, 'name'));
        $this->assertSame(array(2, 1, 1, 0), array_column($rows, 'count'));
    }

    // ticket #681
    public function testOrderByWithCoalesce(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name')
          ->from('User u')
          ->orderby('COALESCE(u.id, u.name) DESC');
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e WHERE (e.type = 0) ORDER BY COALESCE(e.id, e.name) DESC', $q->getSqlQuery());
        $this->assertSame(array(4, 3, 2, 1), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testOrderByFallsBackToNameForNullLogins(): void
    {
        $rows = $this->query->select('u.name')->from('User u')
            ->orderBy('COALESCE(u.loginname, u.name) ASC')->fetchArray();
        self::assertIsArray($rows);

        $this->assertSame(array('Ada', 'Clara', 'Dan', 'Ben'), array_column($rows, 'name'));
    }

    public function testOrderByWithMultipleCoalesce(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name')
          ->from('User u')
          ->orderby('COALESCE(u.id, u.name) DESC, COALESCE(u.name, u.id) ASC');
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e WHERE (e.type = 0) ORDER BY COALESCE(e.id, e.name) DESC, COALESCE(e.name, e.id) ASC', $q->getSqlQuery());
        $this->assertSame(array(4, 3, 2, 1), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testOrderByWithDifferentOrdering(): void
    {
        $q = new Doctrine_Query();

        $q->select('u.name')
          ->from('User u')
          ->orderby('u.id ASC, u.name DESC');
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e WHERE (e.type = 0) ORDER BY e.id ASC, e.name DESC', $q->getSqlQuery());
        $this->assertSame(array(1, 2, 3, 4), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }
}
