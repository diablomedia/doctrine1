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
 * Doctrine_Query_CopyTestCase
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
class Doctrine_Query_CopyTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testQueryCopy(): void
    {
        $q = new Doctrine_Query();

        $q->from('User u');

        $q2 = $q->copy();

        $this->assertEquals($q->getSqlQuery(), $q2->getSqlQuery());

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertNotSame($q, $q2);
        $this->assertCount(8, $q->fetchArray());
        $this->assertSame(array('zYne'), Doctrine_TestDatabase::resultColumn($q2->where('u.id = ?', 4)->fetchArray(), 'name'));
        $this->assertCount(8, $q->fetchArray());
    }

    public function testCopyOfExecutedQueryKeepsIndependentBindingsAndPagination(): void
    {
        $base = $this->query->from('User u')->where('u.id >= ?', 5)->orderBy('u.id')->limit(2);
        $this->assertSame(array(5, 6), Doctrine_TestDatabase::resultColumn($base->fetchArray(), 'id'));

        $copy = $base->copy()->andWhere('u.id < ?', 9)->offset(1);
        $this->assertSame(array(6, 7), Doctrine_TestDatabase::resultColumn($copy->fetchArray(), 'id'));
        $this->assertSame(array(5, 9), $copy->getFlattenedParams());
        $this->assertSame(array(5), $base->getFlattenedParams());
        $this->assertSame(array(5, 6), Doctrine_TestDatabase::resultColumn($base->fetchArray(), 'id'));
    }

    public function testCopyOfQueryWithSubqueryDoesNotShareParameters(): void
    {
        $base = $this->query->from('User u')->where('u.id >= ?', 5)
            ->andWhere('u.id IN (SELECT p.entity_id FROM Phonenumber p)')->orderBy('u.id');
        $this->assertSame(range(5, 11), Doctrine_TestDatabase::resultColumn($base->fetchArray(), 'id'));

        $copy = $base->copy()->andWhere('u.id < ?', 8);
        $this->assertSame(array(5, 6, 7), Doctrine_TestDatabase::resultColumn($copy->fetchArray(), 'id'));
        $this->assertSame(array(5), $base->getFlattenedParams());
        $this->assertSame(range(5, 11), Doctrine_TestDatabase::resultColumn($base->fetchArray(), 'id'));
    }
}
