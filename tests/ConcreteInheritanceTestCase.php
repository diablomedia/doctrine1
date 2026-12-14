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
 * Doctrine_ConcreteInheritance_TestCase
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
class Doctrine_ConcreteInheritanceTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('ConcreteParent', 'ConcreteChild');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testChildInheritsParentColumns(): void
    {
        $table = $this->connection->getTable('ConcreteChild');
        $this->assertTrue($table->hasColumn('name'));
        $this->assertTrue($table->hasColumn('child_column'));

        $parent       = new ConcreteParent();
        $parent->name = 'Parent';
        $parent->save();
        $child               = new ConcreteChild();
        $child->name         = 'Child';
        $child->child_column = 'Extra';
        $child->save();
        $this->conn->clear();

        $this->assertCount(1, $parent->getTable());
        $reloaded = $parent->getTable()->find($parent->id);
        self::assertInstanceOf(ConcreteParent::class, $reloaded);
        $this->assertSame('Parent', $reloaded->name);
        $stored = $table->find($child->id);
        self::assertInstanceOf(ConcreteChild::class, $stored);
        $this->assertSame('Child', $stored->name);
        $this->assertSame('Extra', $stored->child_column);
    }

}

class ConcreteMain extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
    }
}

/**
 * @property int|string|null $id
 * @property string|null $name
 */
class ConcreteParent extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
    }
}

/**
 * @property string|null $child_column
 */
class ConcreteChild extends ConcreteParent
{
    public function setTableDefinition()
    {
        parent::setTableDefinition();
        $this->hasColumn('child_column', 'string', 255);
    }
}
