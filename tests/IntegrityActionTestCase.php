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
 * Doctrine_IntegrityActionTestCase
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
class Doctrine_IntegrityActionTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('CascadeDeleteTest', 'CascadeDeleteRelatedTest', 'CascadeDeleteRelatedTest2');

        parent::prepareTables();
    }
    public function testIntegrityActionsAreAddedIntoGlobalActionsArray(): void
    {
        $relation = $this->conn->getTable('CascadeDeleteRelatedTest')->getRelation('CascadeDeleteTest');
        $this->assertSame('CASCADE', $relation['onDelete']);
        $this->assertSame('SET NULL', $relation['onUpdate']);
    }
    public function testOnDeleteCascadeEmulation(): void
    {
        $c                                             = new CascadeDeleteTest;
        $c->name                                       = 'c 1';
        $c->Related->offsetGet(null)->name             = 'r 1';
        $c->Related->offsetGet(null)->name             = 'r 2';
        $c->Related[0]->Related->offsetGet(null)->name = 'r r 1';
        $c->Related[1]->Related->offsetGet(null)->name = 'r r 2';

        $c->save();

        $this->connection->clear();

        $c = $this->conn->queryOne('FROM CascadeDeleteTest c WHERE c.id = 1');
        self::assertInstanceOf(CascadeDeleteTest::class, $c);

        $c->delete();
        $this->assertFalse($c->exists());
        $this->conn->clear();
        $this->assertCount(0, $this->conn->query('FROM CascadeDeleteTest'));
        $survivors = $this->conn->query('FROM CascadeDeleteRelatedTest2');
        $this->assertEqualsCanonicalizing(array('r r 1', 'r r 2'), array_column($survivors->getData(), 'name'));
    }
}
