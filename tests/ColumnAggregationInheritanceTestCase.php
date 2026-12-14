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
 * Doctrine_ColumnAggregationInheritanceTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @author      Bjarte Stien Karlsen <bjartka@pvv.ntnu.no>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('inheritance')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_ColumnAggregationInheritanceTestCase extends Doctrine_UnitTestCase
{
    /** @var ?Entity */
    protected $otherEntity = null;

    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        parent::prepareData();
        //we create a test entity that is not a user and not a group
        $entity       = new Entity();
        $entity->name = 'Other Entity';
        $entity->type = 2;
        $entity->save();
        $this->otherEntity = $entity;
    }

    public function testQueriedClassReturnedIfNoSubclassMatch(): void
    {
        $q           = new Doctrine_Query();
        $entityOther = $q->from('Entity')->where('id = ?')->execute(array($this->otherEntity->id))->getFirst();
        $this->assertSame(Entity::class, $entityOther::class);
    }

    public function testSubclassReturnedIfInheritanceMatches(): void
    {
        $q     = new Doctrine_Query();
        $group = $q->from('Entity')->where('id=?')->execute(array(1))->getFirst();
        $this->assertInstanceOf(Group::class, $group);

        $q    = new Doctrine_Query();
        $user = $q->from('Entity')->where('id=?')->execute(array(5))->getFirst();
        $this->assertInstanceOf(User::class, $user);
    }

    public function testStringColumnInheritance(): void
    {
        $q = new Doctrine_Query();
        $q->select('g.name')->from('Group g');
        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name FROM entity e WHERE (e.type = 1)', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing(
            array('Drama Actors', 'Quality Actors', 'Action Actors'),
            Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'name')
        );
    }

    public function testSubclassFieldSetWhenCreatingNewSubclassedRecord(): void
    {
        $child       = new User();
        $child->name = 'Pedro';
        $this->assertTrue(isset($child->type));

        $child->save();
        $this->assertEquals('0', $child->type);

        $this->conn->clear();
        $entity = $this->conn->getTable('Entity')->find($child->id);
        $this->assertInstanceOf(User::class, $entity);
        $this->assertSame('Pedro', $entity->name);
    }
}
