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
 * Doctrine_Template_TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1228TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'RelA';
        $this->tables[] = 'RelB';
        $this->tables[] = 'RelC';
        $this->tables[] = 'RelD';
        $this->tables[] = 'RelE';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        // first branch of the 'object hierarchy'
        $e1       = new RelE();
        $e1->name = 'e 1';
        $e1->save();

        $d1           = new RelD();
        $d1->name     = 'd 1';
        $d1->rel_e_id = $e1->id;
        $d1->save();

        $c1           = new RelC();
        $c1->name     = 'c 1';
        $c1->rel_d_id = $d1->id;
        $c1->save();

        $b1           = new RelB();
        $b1->name     = 'b 1';
        $b1->rel_c_id = $c1->id;
        $b1->save();

        $a1           = new RelA();
        $a1->name     = 'a 1';
        $a1->rel_b_id = $b1->id;
        $a1->save();

        // second branch, contains only top level
        /* uncomment this to make it work
        $b2 = new RelB();
        $b2->name = "b 2";
        $b2->save();
        */
        $a2       = new RelA();
        $a2->name = 'a 2';
        // uncomment this, too
        // $a2->rel_b_id = $b2->id;
        $a2->save();


        $e2       = new RelE();
        $e2->name = 'e 2';
        $e2->save();

        // third branch, full depth again
        $d3           = new RelD();
        $d3->name     = 'd 3';
        $d3->rel_e_id = $e2->id;
        $d3->save();

        $c3           = new RelC();
        $c3->name     = 'c 3';
        $c3->rel_d_id = $d3->id;
        $c3->save();

        $b3           = new RelB();
        $b3->name     = 'b 3';
        $b3->rel_c_id = $c3->id;
        $b3->save();

        $a3           = new RelA();
        $a3->name     = 'a 3';
        $a3->rel_b_id = $b3->id;
        $a3->save();
    }

    public function testHydrationSkippingRelationIfNotSetOnSiblingDepth3(): void
    {
        $q = new Doctrine_Query();
        $q->from('RelA a');
        $q->leftJoin('a.b ab');
        $q->leftJoin('ab.c abc');
        $q->orderBy('a.id ASC');
        $res = $q->execute();
        //$res = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        //var_dump($res/*->toArray(true)*/);

        $this->assertEquals('a 1', $res->getFirst()->get('name'));
        $this->assertTrue($res->getFirst()->get('b')->exists());
        $this->assertTrue($res->getFirst()->get('b')->get('c')->exists());
    }

    public function testHydrationSkippingRelationIfNotSetOnSiblingDepth4(): void
    {
        $q = new Doctrine_Query();
        $q->from('RelA a');
        $q->leftJoin('a.b ab');
        $q->leftJoin('ab.c abc');
        $q->leftJoin('abc.d abcd');
        $q->orderBy('a.id ASC');
        $res = $q->execute();
        //$res = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        //var_dump($res/*->toArray(true)*/);

        $this->assertEquals('a 1', $res->getFirst()->get('name'));
        $this->assertTrue($res->getFirst()->get('b')->exists());
        $this->assertTrue($res->getFirst()->get('b')->get('c')->exists());
        $this->assertTrue($res->getFirst()->get('b')->get('c')->get('d')->exists());
    }

    public function testHydrationSkippingRelationIfNotSetOnSiblingDepth5(): void
    {
        $q = new Doctrine_Query();
        $q->from('RelA a');
        $q->leftJoin('a.b ab');
        $q->leftJoin('ab.c abc');
        $q->leftJoin('abc.d abcd');
        $q->leftJoin('abcd.e abcde');
        $q->orderBy('a.id ASC');
        $res = $q->execute();
        //$res = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY);

        //var_dump($res/*->toArray(true)*/);

        $this->assertEquals('a 1', $res->getFirst()->get('name'));
        $this->assertTrue($res->getFirst()->get('b')->exists());
        $this->assertTrue($res->getFirst()->get('b')->get('c')->exists());
        $this->assertTrue($res->getFirst()->get('b')->get('c')->get('d')->exists());
        $this->assertTrue($res->getFirst()->get('b')->get('c')->get('d')->get('e')->exists());
    }
}

/**
 * @property string|null $name
 * @property int|string|null $rel_b_id
 */
class RelA extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('rel_a');
        $this->hasColumn('name', 'string', 25, array());
        $this->hasColumn('rel_b_id', 'integer', 10, array());
    }

    public function setUp()
    {
        $this->HasOne('RelB as b', array('local' => 'rel_b_id', 'foreign' => 'id'));
    }
}

/**
 * @property int|string|null $id
 * @property string|null $name
 * @property int|string|null $rel_c_id
 */
class RelB extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('rel_b');
        $this->hasColumn('name', 'string', 25, array());
        $this->hasColumn('rel_c_id', 'integer', 10, array());
    }

    public function setUp()
    {
        $this->HasOne('RelC as c', array('local' => 'rel_c_id', 'foreign' => 'id'));
    }
}

/**
 * @property int|string|null $id
 * @property string|null $name
 * @property int|string|null $rel_d_id
 */
class RelC extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('rel_c');
        $this->hasColumn('name', 'string', 25, array());
        $this->hasColumn('rel_d_id', 'integer', 10, array());
    }

    public function setUp()
    {
        $this->HasOne('RelD as d', array('local' => 'rel_d_id', 'foreign' => 'id'));
    }
}

/**
 * @property int|string|null $id
 * @property string|null $name
 * @property int|string|null $rel_e_id
 */
class RelD extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('rel_d');
        $this->hasColumn('name', 'string', 25, array());
        $this->hasColumn('rel_e_id', 'integer', 10, array());
    }

    public function setUp()
    {
        $this->HasOne('RelE as e', array('local' => 'rel_e_id', 'foreign' => 'id'));
    }
}

/**
 * @property int|string|null $id
 * @property string|null $name
 */
class RelE extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('rel_e');
        $this->hasColumn('name', 'string', 25, array());
    }

    public function setUp()
    {
    }
}
