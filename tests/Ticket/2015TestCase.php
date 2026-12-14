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
 * Doctrine_Ticket_2015TestCase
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
class Doctrine_Ticket_2015TestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
        $deer        = new mkAnimal();
        $deer->title = 'Cervus Elaphus';
        $deer->save();

        $beech        = new mkPlant();
        $beech->title = 'Fagus sylvatica';
        $beech->save();
    }

    public function testColumnAggregation(): void
    {
        $animal = Doctrine_Core::getTable('mkNode')->findOneById(1);
        $this->assertInstanceOf(mkAnimal::class, $animal);

        $plant = Doctrine_Core::getTable('mkOrganism')->findOneById(2);
        $this->assertInstanceOf(mkPlant::class, $plant);
    }

    public function prepareTables(): void
    {
        $this->tables = array('mkNode');
        parent::prepareTables();
    }
}

/**
 * @property string|null $title
 */
class mkNode extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('mk_node');
        $this->hasColumn('id', 'integer', 4, array('type' => 'integer', 'autoincrement' => true, 'primary' => true, 'length' => 4));
        $this->hasColumn('title', 'string', 255);
        $this->hasColumn('type', 'string', 50);
        $this->hasColumn('sub_type', 'string', 50);

        $this->setSubclasses(array(
            'mkOrganism' => array(
                'type' => 'organism',
            ),
            'mkAnimal' => array(
                'type'     => 'organism',
                'sub_type' => 'animal',
            ),
            'mkPlant' => array(
                'type'     => 'organism',
                'sub_type' => 'plant',
            ),
        ));
    }
}

class mkOrganism extends mkNode
{
    public function setTableDefinition()
    {
        parent::setTableDefinition();

        $this->setSubclasses(array(
            'mkAnimal' => array(
                'type'     => 'organism',
                'sub_type' => 'animal',
            ),
            'mkPlant' => array(
                'type'     => 'organism',
                'sub_type' => 'plant',
            ),
        ));
    }
}

class mkAnimal extends mkOrganism
{
}

class mkPlant extends mkOrganism
{
}
