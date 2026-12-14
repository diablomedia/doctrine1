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
 * Doctrine_Ticket_1545TestCase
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
class Doctrine_Ticket_1545TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Ticket_1545_Foo';
        parent::prepareTables();
    }

    public function testTest(): void
    {
        $foo    = new Ticket_1545_Foo();
        $foo->a = null;
        $this->assertEquals(null, $foo->b);
        $foo->custom = 'test';
        $this->assertEquals($foo->custom, $foo->b);
    }
}

/**
 * @property string|null $a
 * @property string|null $b
 * @property string|null $custom
 */
class Ticket_1545_Foo extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('a', 'string');
    }

    public function setUp()
    {
        $this->unshiftFilter(new Ticket_1545_FooFilter());
    }
}

class Ticket_1545_FooFilter extends Doctrine_Record_Filter
{
    public function init()
    {
    }

    public function filterGet(Doctrine_Record $record, $name)
    {
        \PHPUnit\Framework\Assert::assertInstanceOf(Ticket_1545_Foo::class, $record);
        if ($name == 'b') {
            return $record->a;
        } elseif ($name == 'custom') {
            return $record->a;
        }
    }

    public function filterSet(Doctrine_Record $record, $name, $value)
    {
        \PHPUnit\Framework\Assert::assertInstanceOf(Ticket_1545_Foo::class, $record);
        if ($name == 'custom') {
            $record->a = $value . '2';
        }

        return $record;
    }
}
