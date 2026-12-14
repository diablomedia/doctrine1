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
 * Doctrine_Ticket_1461TestCase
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
class Doctrine_Ticket_1461TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testFetchArraySupportsTwoAggregates(): void
    {
        $q = new Doctrine_Query();

        $q->select("u.*, p.*, CONCAT(u.name, '_1') concat1, CONCAT(u.name, '_2') concat2")
            ->from('User u')
            ->innerJoin('u.Phonenumber p')
            ->where('u.name = ?', 'zYne');

        $users = $q->fetchArray();
        $this->assertCount(1, $users);

        $this->assertSame('zYne_1', $users[0]['concat1']);
        $this->assertSame('zYne_2', $users[0]['concat2']);
    }

    public function testFetchArraySupportsTwoAggregatesInRelation(): void
    {
        $q = new Doctrine_Query();

        $q->select("u.*, p.*, CONCAT(p.phonenumber, '_1') concat1, CONCAT(p.phonenumber, '_2') concat2")
            ->from('User u')
            ->innerJoin('u.Phonenumber p')
            ->where('u.name = ?', 'zYne');

        $users = $q->fetchArray();
        $this->assertCount(1, $users);

        $this->assertSame('123 123_2', $users[0]['concat2']);
        $this->assertSame('123 123_1', $users[0]['concat1']);
    }

    public function testFetchArraySupportsTwoAggregatesInRelationAndRoot(): void
    {
        $q = new Doctrine_Query();

        $q->select("u.*, p.*, CONCAT(u.name, '_1') concat1, CONCAT(u.name, '_2') concat2, CONCAT(p.phonenumber, '_3') concat3, CONCAT(p.phonenumber, '_3') concat4")
            ->from('User u')
            ->innerJoin('u.Phonenumber p')
            ->where('u.name = ?', 'zYne');

        $users = $q->fetchArray();
        $this->assertCount(1, $users);

        $this->assertSame('zYne_1', $users[0]['concat1']);
        $this->assertSame('zYne_2', $users[0]['concat2']);
        $this->assertSame('123 123_3', $users[0]['concat3']);
        $this->assertSame('123 123_3', $users[0]['concat4']);
    }
}
