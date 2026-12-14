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
 * Doctrine_Hydrate_CollectionInitializationTestCase
 *
 * @package     Doctrine
 * @author      Roman Borschel <roman@code-factory.org>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Hydrate_CollectionInitializationTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
        $user       = new User();
        $user->name = 'romanb';

        $user->Phonenumber[0]->phonenumber = '112';
        $user->Phonenumber[1]->phonenumber = '110';

        $user->save();
    }

    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity', 'Phonenumber');
        parent::prepareTables();
    }

    public function testCollectionsAreReinitializedOnHydration(): void
    {
        // query for user with first phonenumber.
        $q = Doctrine_Query::create();
        $q->select('u.*, p.*')->from('User u')->innerJoin('u.Phonenumber p')
                ->where("p.phonenumber = '112'");

        $users = $q->execute();
        $this->assertCount(1, $users);
        $this->assertCount(1, $users[0]->Phonenumber);
        $this->assertEquals('112', $users[0]->Phonenumber[0]->phonenumber);

        // now query again. this time for the other phonenumber. collection should be re-initialized.
        $q = Doctrine_Query::create();
        $q->select('u.*, p.*')->from('User u')->innerJoin('u.Phonenumber p')
                ->where("p.phonenumber = '110'");
        $users = $q->execute();
        $this->assertCount(1, $users);
        $this->assertCount(1, $users[0]->Phonenumber);
        $this->assertEquals('110', $users[0]->Phonenumber[0]->phonenumber);

        // now query again. this time for both phonenumbers. collection should be re-initialized.
        $q = Doctrine_Query::create();
        $q->select('u.*, p.*')->from('User u')->innerJoin('u.Phonenumber p')->orderBy('p.id');
        $users = $q->execute();
        $this->assertCount(1, $users);
        $this->assertCount(2, $users[0]->Phonenumber);
        $this->assertEquals('112', $users[0]->Phonenumber[0]->phonenumber);
        $this->assertEquals('110', $users[0]->Phonenumber[1]->phonenumber);

        // now query AGAIN for both phonenumbers. collection should be re-initialized (2 elements, not 4).
        $q = Doctrine_Query::create();
        $q->select('u.*, p.*')->from('User u')->innerJoin('u.Phonenumber p')->orderBy('p.id');
        $users = $q->execute();
        $this->assertCount(1, $users);
        $this->assertCount(2, $users[0]->Phonenumber);
        $this->assertEquals('112', $users[0]->Phonenumber[0]->phonenumber);
        $this->assertEquals('110', $users[0]->Phonenumber[1]->phonenumber);
    }
}
