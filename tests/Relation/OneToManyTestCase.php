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
 * Doctrine_Relation_OneToOne_TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('relation')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Relation_OneToManyTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('Entity', 'Phonenumber', 'Email', 'Policy', 'PolicyAsset', 'Role', 'Auth');

        parent::prepareTables();
    }
    public function testRelationParsing(): void
    {
        $table = $this->conn->getTable('Entity');

        $rel = $table->getRelation('Phonenumber');

        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $rel);

        $rel = $table->getRelation('Email');

        $this->assertInstanceOf(Doctrine_Relation_LocalKey::class, $rel);
    }

    public function testRelationParsing2(): void
    {
        $table = $this->conn->getTable('Phonenumber');

        $rel = $table->getRelation('Entity');

        $this->assertInstanceOf(Doctrine_Relation_LocalKey::class, $rel);
    }

    public function testRelationParsing3(): void
    {
        $table = $this->conn->getTable('Policy');

        $rel = $table->getRelation('PolicyAssets');

        $this->assertInstanceOf(Doctrine_Relation_ForeignKey::class, $rel);
    }
    public function testRelationSaving(): void
    {
        $p                = new Policy();
        $p->policy_number = '123';

        $a        = new PolicyAsset();
        $a->value = '123.13';

        $p->PolicyAssets[] = $a;
        $p->save();

        $this->assertEquals('123', $a->policy_number);
        $this->conn->clear();
        $reloaded = $this->conn->getTable('PolicyAsset')->find($a->id);
        self::assertInstanceOf(PolicyAsset::class, $reloaded);
        $this->assertSame(123, $reloaded->policy_number);
    }
    public function testRelationSaving2(): void
    {
        $e       = new Entity();
        $e->name = 'test';
        $e->save();

        $nr              = new Phonenumber();
        $nr->phonenumber = '1234556';
        $nr->save();
        $nr->Entity = $e;
        $this->assertSame($e, $nr->Entity);
        $nr->save();
        $this->conn->clear();
        $reloaded = $this->conn->getTable('Phonenumber')->find($nr->id);
        self::assertInstanceOf(Phonenumber::class, $reloaded);
        $this->assertSame('test', $reloaded->Entity->name);
    }
    public function testRelationSaving3(): void
    {
        // create roles and user with role1 and role2
        $this->conn->beginTransaction();
        $role       = new Role();
        $role->name = 'role1';
        $role->save();

        $auth       = new Auth();
        $auth->name = 'auth1';
        $auth->Role = $role;
        $auth->save();

        $this->conn->commit();

        $this->conn->clear();

        $auths = $this->conn->query('FROM Auth a LEFT JOIN a.Role r');

        $this->assertEquals('role1', $auths[0]->Role->name);
    }
}
