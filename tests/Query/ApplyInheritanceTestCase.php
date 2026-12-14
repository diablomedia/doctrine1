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
 * Doctrine_Query_ApplyInheritanceTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('inheritance')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Query_ApplyInheritanceTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('InheritanceDeal', 'InheritanceEntityUser', 'InheritanceUser');

        parent::prepareTables();
    }

    public function testApplyInheritance(): void
    {
        $user           = new InheritanceUser();
        $user->username = 'Alex';
        $user->save();
        foreach (array(1 => 'Included', 2 => 'Other type') as $type => $name) {
            $deal       = new InheritanceDeal();
            $deal->name = $name;
            $deal->save();
            $link            = new InheritanceEntityUser();
            $link->type      = $type;
            $link->user_id   = $user->id;
            $link->entity_id = $deal->id;
            $link->save();
        }
        $this->conn->clear();

        $query = new Doctrine_Query();
        $query->from('InheritanceDeal d, d.Users u');
        $query->where('u.id = 1');

        $sql = 'SELECT i.id AS i__id, i.name AS i__name, i2.id AS i2__id, i2.username AS i2__username FROM inheritance_deal i LEFT JOIN inheritance_entity_user i3 ON (i.id = i3.entity_id) AND i3.type = 1 LEFT JOIN inheritance_user i2 ON i2.id = i3.user_id WHERE (i2.id = 1)';

        $this->assertEquals($sql, $query->getSqlQuery());
        $rows = $query->fetchArray();
        self::assertIsArray($rows);
        $this->assertSame(array('Included'), array_column($rows, 'name'));
        $this->assertSame(array('Alex'), array_column($rows[0]['Users'], 'username'));
    }
}
