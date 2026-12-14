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
 * Doctrine_CustomPrimaryKeyTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('unsorted')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_CustomPrimaryKeyTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('CustomPK');

        parent::prepareTables();
    }

    public function testOperations(): void
    {
        $c = new CustomPK();
        $this->assertInstanceOf(Doctrine_Record::class, $c);

        $c->name = 'custom pk test';
        $this->assertEquals(array(), $c->identifier());

        $c->save();
        $this->assertEquals(array('uid' => 1), $c->identifier());
        $this->connection->clear();

        $c = $this->connection->getTable('CustomPK')->find(1);
        self::assertInstanceOf(CustomPK::class, $c);

        $this->assertEquals(array('uid' => 1), $c->identifier());
        $c->name = 'updated';
        $c->save();
        $this->connection->clear();

        $table  = $this->connection->getTable('CustomPK');
        $loaded = $table->find(1);
        self::assertInstanceOf(CustomPK::class, $loaded);
        $this->assertSame('updated', $loaded->name);
        $loaded->delete();
        $this->connection->clear();
        $this->assertFalse($table->find(1));
    }
}
