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
 * Doctrine_Query_Registry
 *
 * @package     Doctrine
 * @subpackage  Query
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Table_NamedQueryTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('MyFoo');

        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $f1         = new MyFoo();
        $f1->name   = 'jwage';
        $f1->value0 = 0;
        $f1->save();

        $f2         = new MyFoo();
        $f2->name   = 'jonwage';
        $f2->value0 = 1;
        $f2->save();

        $f3         = new MyFoo();
        $f3->name   = 'jonathanwage';
        $f3->value0 = 2;
        $f3->save();
    }


    public function testNamedQueryBindsEachIdAndPreservesZero(): void
    {
        $this->conn->clear();
        $query = $this->conn->getTable('MyFoo')->createNamedQuery('get.by.id');
        $first = $query->fetchOne(array(1));
        self::assertInstanceOf(MyFoo::class, $first);
        $this->assertSame('jwage', $first->name);
        $this->assertSame(0, $first->value0);
        $this->assertSame('jonwage', $query->fetchOne(array(2))->name);
        $this->assertFalse($query->fetchOne(array(0)));
    }

    public function testNamedQuerySupport(): void
    {
        $table = Doctrine_Core::getTable('MyFoo');

        $this->assertEquals(
            'SELECT m.id AS m__id, m.name AS m__name, m.value0 AS m__value0 FROM my_foo m WHERE (m.id = ?)',
            $table->createNamedQuery('get.by.id')->getSqlQuery()
        );

        $this->assertEquals(
            'SELECT m.id AS m__id, m.value0 AS m__value0 FROM my_foo m WHERE (LOWER(m.name) LIKE LOWER(?))',
            $table->createNamedQuery('get.by.similar.names')->getSqlQuery()
        );

        $this->assertEquals(2, $table->createNamedQuery('get.by.similar.names')->count(array('%jon%wage%')));

        $items = $table->find('get.by.similar.names', array('%jon%wage%'));

        $this->assertCount(2, $items);
    }
}


/**
 * @property string|null $name
 * @property int|string|null $value0
 */
class MyFoo extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
        $this->hasColumn('value0', 'integer', 4);
    }
}


class MyFooTable extends Doctrine_Table
{
    public function construct()
    {
        $this->addNamedQuery('get.by.id', 'SELECT f.* FROM MyFoo f WHERE f.id = ?');
        $this->addNamedQuery(
            'get.by.similar.names',
            Doctrine_Query::create()
                ->select('f.id, f.value0')
                ->from('MyFoo f')
                ->where('LOWER(f.name) LIKE LOWER(?)')
        );
    }
}
