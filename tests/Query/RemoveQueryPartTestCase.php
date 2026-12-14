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
 * Doctrine_Query_Copy_TestCase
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
class Doctrine_Query_RemoveQueryPartTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testQueryRemoveOrderByPart(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u');
        $q->orderBy('u.id DESC');
        $this->assertSame(range(11, 4), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));

        $q->removeDqlQueryPart('orderby');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing(range(4, 11), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testQueryRemoveLimitPart(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u');
        $q->limit(2);
        $q->removeDqlQueryPart('limit');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing(range(4, 11), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testQueryRemoveOffsetPart(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u');
        $q->offset(10);
        $q->removeDqlQueryPart('offset');

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing(range(4, 11), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testQuerySetLimitToZero(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u');
        $q->limit(2);
        $q->limit(0);

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing(range(4, 11), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testQuerySetOffsetToZero(): void
    {
        $q = new Doctrine_Query();
        $q->from('User u');
        $q->offset(20);
        $q->offset(0);

        $this->assertEquals('SELECT e.id AS e__id, e.name AS e__name, e.loginname AS e__loginname, e.password AS e__password, e.type AS e__type, e.created AS e__created, e.updated AS e__updated, e.email_id AS e__email_id FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertEqualsCanonicalizing(range(4, 11), Doctrine_TestDatabase::resultColumn($q->fetchArray(), 'id'));
    }

    public function testRemovingOffsetPreservesTheLimitAndFilter(): void
    {
        $query = $this->query->from('User u')->where('u.id < ?', 9)->orderBy('u.id DESC')
            ->limit(2)->offset(3);
        $query->removeDqlQueryPart('offset');

        $this->assertSame(array(8, 7), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'id'));
    }

    public function testRemovingLimitAfterExecutionRestoresAllMatches(): void
    {
        $query = $this->query->from('User u')->orderBy('u.id')->limit(1);
        $this->assertSame(array(4), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'id'));

        $query->removeDqlQueryPart('limit');
        $this->assertSame(range(4, 11), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'id'));
    }
}
