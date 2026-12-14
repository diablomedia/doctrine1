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
 * Doctrine_Hydrate_ScalarTestCase
 *
 * @package     Doctrine
 * @author      Roman Borschel <roman@code-factory.org>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.1
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Hydrate_ScalarTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
        $user                              = new User();
        $user->name                        = 'romanb';
        $user->Phonenumber[0]->phonenumber = '112';
        $user->Phonenumber[1]->phonenumber = '110';
        $user->save();
    }

    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Phonenumber');
        parent::prepareTables();
    }

    public function testScalarHydrationConvertsBooleanColumnsButPreservesAggregates(): void
    {
        // An aggregate named after a boolean field must still retain its numeric value.
        $driver = new Doctrine_Hydrator_ScalarDriver(
            array('b' => array('table' => $this->conn->getTable('BooleanTest'), 'agg' => array('is_working'))),
            array('t' => 'b'),
            Doctrine_Core::HYDRATE_SCALAR
        );
        $stmt = $this->conn->execute(
            'SELECT 1 AS T__ID, 1 AS DOCTRINE_ROWNUM, 0 AS T__IS_WORKING_NOTNULL, 3 AS T__0
             UNION ALL SELECT 2, 2, 1, 0'
        );

        $this->assertSame(array(
            array('b_id' => 1, 'b_is_working_notnull' => false, 'b_is_working' => 3),
            array('b_id' => 2, 'b_is_working_notnull' => true, 'b_is_working' => 0),
        ), $driver->hydrateResultSet($stmt));
    }

    public function testHydrateScalarWithJoin(): void
    {
        $q = Doctrine_Query::create();
        $q->select('u.*, p.*')
            ->from('User u')
            ->innerJoin('u.Phonenumber p')->orderBy('p.id');

        $res = $q->execute(array(), Doctrine_Core::HYDRATE_SCALAR);

        $this->assertTrue(is_array($res));
        $this->assertCount(2, $res);
        //row1
        $this->assertEquals(1, $res[0]['u_id']);
        $this->assertEquals('romanb', $res[0]['u_name']);
        $this->assertEquals(null, $res[0]['u_loginname']);
        $this->assertEquals(null, $res[0]['u_password']);
        $this->assertEquals(0, $res[0]['u_type']);
        $this->assertEquals(null, $res[0]['u_created']);
        $this->assertEquals(null, $res[0]['u_updated']);
        $this->assertEquals(null, $res[0]['u_email_id']);
        $this->assertEquals(1, $res[0]['p_id']);
        $this->assertEquals(112, $res[0]['p_phonenumber']);
        $this->assertEquals(1, $res[0]['p_entity_id']);
        //row2
        $this->assertEquals(1, $res[1]['u_id']);
        $this->assertEquals('romanb', $res[1]['u_name']);
        $this->assertEquals(null, $res[1]['u_loginname']);
        $this->assertEquals(null, $res[1]['u_password']);
        $this->assertEquals(0, $res[1]['u_type']);
        $this->assertEquals(null, $res[1]['u_created']);
        $this->assertEquals(null, $res[1]['u_updated']);
        $this->assertEquals(null, $res[1]['u_email_id']);
        $this->assertEquals(2, $res[1]['p_id']);
        $this->assertEquals(110, $res[1]['p_phonenumber']);
        $this->assertEquals(1, $res[1]['p_entity_id']);

        $q->free();
    }

    public function testHydrateScalar(): void
    {
        $q = Doctrine_Query::create();
        $q->select('u.*')->from('User u');

        $res = $q->execute(array(), Doctrine_Core::HYDRATE_SCALAR);

        $this->assertTrue(is_array($res));
        $this->assertCount(1, $res);
        //row1
        $this->assertEquals(1, $res[0]['u_id']);
        $this->assertEquals('romanb', $res[0]['u_name']);
        $this->assertEquals(null, $res[0]['u_loginname']);
        $this->assertEquals(null, $res[0]['u_password']);
        $this->assertEquals(0, $res[0]['u_type']);
        $this->assertEquals(null, $res[0]['u_created']);
        $this->assertEquals(null, $res[0]['u_updated']);
        $this->assertEquals(null, $res[0]['u_email_id']);

        $q->free();
    }

    public function testHydrateSingleScalarDoesNotAddPKToSelect(): void
    {
        $q = Doctrine_Query::create();
        $q->select('u.name')->from('User u');
        $res = $q->execute(array(), Doctrine_Core::HYDRATE_SINGLE_SCALAR);
        $this->assertEquals('romanb', $res);
        $q->free();
    }

    public function testHydrateSingleScalarWithAggregate(): void
    {
        $q = Doctrine_Query::create();
        $q->select('COUNT(u.id) num_ids')->from('User u');
        $res = $q->execute(array(), Doctrine_Core::HYDRATE_SINGLE_SCALAR);
        $this->assertEquals(1, $res);
        $q->free();
    }

    public function testHydrateScalarWithJoinAndAggregate(): void
    {
        $q = Doctrine_Query::create();
        $q->select('u.id, UPPER(u.name) nameUpper, p.*')
            ->from('User u')
            ->innerJoin('u.Phonenumber p')->orderBy('p.id');

        $res = $q->execute(array(), Doctrine_Core::HYDRATE_SCALAR);

        $this->assertTrue(is_array($res));
        $this->assertCount(2, $res);

        //row1
        $this->assertEquals(1, $res[0]['u_id']);
        $this->assertEquals('ROMANB', $res[0]['u_nameUpper']);
        $this->assertEquals(1, $res[0]['p_id']);
        $this->assertEquals(112, $res[0]['p_phonenumber']);
        $this->assertEquals(1, $res[0]['p_entity_id']);
        //row2
        $this->assertEquals(1, $res[1]['u_id']);
        $this->assertEquals('ROMANB', $res[1]['u_nameUpper']);
        $this->assertEquals(2, $res[1]['p_id']);
        $this->assertEquals(110, $res[1]['p_phonenumber']);
        $this->assertEquals(1, $res[1]['p_entity_id']);

        $q->free();
    }

    public function testHydrateArrayShallowWithJoin(): void
    {
        $q = Doctrine_Query::create();
        $q->select('u.*, p.id as phonenumber_id, p.phonenumber, p.entity_id')
            ->from('User u')
            ->innerJoin('u.Phonenumber p')->orderBy('p.id');

        $res = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY_SHALLOW);

        $this->assertTrue(is_array($res));
        $this->assertCount(2, $res);
        //row1
        $this->assertEquals(1, $res[0]['id']);
        $this->assertEquals('romanb', $res[0]['name']);
        $this->assertEquals(null, $res[0]['loginname']);
        $this->assertEquals(null, $res[0]['password']);
        $this->assertEquals(0, $res[0]['type']);
        $this->assertEquals(null, $res[0]['created']);
        $this->assertEquals(null, $res[0]['updated']);
        $this->assertEquals(null, $res[0]['email_id']);
        $this->assertEquals(1, $res[0]['phonenumber_id']);
        $this->assertEquals(112, $res[0]['phonenumber']);
        $this->assertEquals(1, $res[0]['entity_id']);
        //row2
        $this->assertEquals(1, $res[1]['id']);
        $this->assertEquals('romanb', $res[1]['name']);
        $this->assertEquals(null, $res[1]['loginname']);
        $this->assertEquals(null, $res[1]['password']);
        $this->assertEquals(0, $res[1]['type']);
        $this->assertEquals(null, $res[1]['created']);
        $this->assertEquals(null, $res[1]['updated']);
        $this->assertEquals(null, $res[1]['email_id']);
        $this->assertEquals(2, $res[1]['phonenumber_id']);
        $this->assertEquals(110, $res[1]['phonenumber']);
        $this->assertEquals(1, $res[1]['entity_id']);

        $q->free();
    }

    public function testHydrateArrayShallow(): void
    {
        $q = Doctrine_Query::create();
        $q->select('u.*')->from('User u');

        $res = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY_SHALLOW);

        $this->assertTrue(is_array($res));
        $this->assertCount(1, $res);
        //row1
        $this->assertEquals(1, $res[0]['id']);
        $this->assertEquals('romanb', $res[0]['name']);
        $this->assertEquals(null, $res[0]['loginname']);
        $this->assertEquals(null, $res[0]['password']);
        $this->assertEquals(0, $res[0]['type']);
        $this->assertEquals(null, $res[0]['created']);
        $this->assertEquals(null, $res[0]['updated']);
        $this->assertEquals(null, $res[0]['email_id']);

        $q->free();
    }

    public function testHydrateArrayShallowWithJoinAndAggregate(): void
    {
        $q = Doctrine_Query::create();
        $q->select('u.id, UPPER(u.name) nameUpper, p.id as phonenumber_id, p.phonenumber, p.entity_id')
            ->from('User u')
            ->innerJoin('u.Phonenumber p')->orderBy('p.id');

        $res = $q->execute(array(), Doctrine_Core::HYDRATE_ARRAY_SHALLOW);

        $this->assertTrue(is_array($res));
        $this->assertCount(2, $res);

        //row1
        $this->assertEquals(1, $res[0]['id']);
        $this->assertEquals('ROMANB', $res[0]['nameUpper']);
        $this->assertEquals(1, $res[0]['id']);
        $this->assertEquals(112, $res[0]['phonenumber']);
        $this->assertEquals(1, $res[0]['entity_id']);
        //row2
        $this->assertEquals(1, $res[1]['id']);
        $this->assertEquals('ROMANB', $res[1]['nameUpper']);
        $this->assertEquals(2, $res[1]['phonenumber_id']);
        $this->assertEquals(110, $res[1]['phonenumber']);
        $this->assertEquals(1, $res[1]['entity_id']);

        $q->free();
    }
}
