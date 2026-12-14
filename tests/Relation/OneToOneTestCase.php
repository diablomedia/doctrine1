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
 * Doctrine_Relation_OneToOneTestCase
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
class Doctrine_Relation_OneToOneTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('gnatUser', 'gnatEmail', 'Email', 'Entity', 'Record_City', 'Record_Country', 'Record_District', 'SelfRefTest');

        parent::prepareTables();
    }

    public function testOneToOneAggregateRelationWithAliasesIsSupported(): void
    {
        $city    = new Record_City();
        $country = $city->Country;

        $this->assertInstanceOf(Record_Country::class, $country);
    }

    public function testSelfReferentialOneToOneRelationsAreSupported(): void
    {
        $ref = new SelfRefTest();

        $rel = $ref->getTable()->getRelation('createdBy');

        $this->assertEquals('id', $rel->getForeign());
        $this->assertEquals('created_by', $rel->getLocal());

        $ref->name            = 'ref 1';
        $ref->createdBy->name = 'ref 2';

        $ref->save();
    }
    public function testSelfReferentialOneToOneRelationsAreSupported2(): void
    {
        $ref                  = new SelfRefTest();
        $ref->name            = 'ref 1';
        $ref->createdBy->name = 'ref 2';

        $ref->save();
        $this->connection->clear();

        $ref = $this->conn->queryOne("FROM SelfRefTest s WHERE s.name = 'ref 1'");
        self::assertInstanceOf(SelfRefTest::class, $ref);
        $this->assertEquals('ref 1', $ref->name);
        $this->assertEquals('ref 2', $ref->createdBy->name);
    }

    public function testUnsetRelation(): void
    {
        $user           = new User();
        $user->name     = 'test';
        $email          = new Email();
        $email->address = 'test@test.com';
        $user->Email    = $email;
        $user->save();
        $this->assertInstanceOf(Email::class, $user->Email);
        $user->Email = Email::getNullObject();
        $user->save();
        $this->assertTrue($user->Email === null);
        $this->conn->clear();
        $reloaded = $this->conn->getTable('User')->find($user->id);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertNull($reloaded->email_id);
    }

    public function testSavingRelatedObjects(): void
    {
        $user           = new gnatUser();
        $user->name     = 'test';
        $email          = new gnatEmail();
        $email->address = 'test3@test.com';
        $user->Email    = $email;
        $user->save();
        $this->assertInstanceOf(gnatEmail::class, $user->Email);
        $this->assertEquals($user->foreign_id, $user->Email->id);
    }
}
