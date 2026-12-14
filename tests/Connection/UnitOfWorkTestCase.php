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
 * Doctrine_Connection_UnitOfWorkTestCase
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
class Doctrine_Connection_UnitOfWorkTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = self::USER_TABLES;
        parent::prepareTables();
    }

    public function testFlush(): void
    {
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        $this->assertTrue(is_numeric($user->Phonenumber[0]->entity_id));

        $email = $this->connection->create('Email');
        self::assertInstanceOf(Email::class, $email);
        $user = $this->connection->create('User');
        self::assertInstanceOf(User::class, $user);
        $user->Email = $email;

        $user->Email->address = 'example@drinkmore.info';
        $this->assertInstanceOf(Email::class, $user->Email);

        $user->name           = 'Example user';
        $user->Group[0]->name = 'Example group 1';
        $user->Group[1]->name = 'Example group 2';

        $user->Phonenumber[0]->phonenumber = '123 123';

        $user->Phonenumber[1]->phonenumber = '321 2132';
        $user->Phonenumber[2]->phonenumber = '123 123';
        $user->Phonenumber[3]->phonenumber = '321 2132';

        $this->assertSame($user, $user->Phonenumber[0]->entity_id);
        $this->assertSame($user, $user->Phonenumber[2]->entity_id);

        $this->connection->flush();

        $this->assertTrue(is_numeric($user->Phonenumber[0]->entity_id));

        $this->assertCount(2, $user->Group);
        $user2 = $user;
        self::assertInstanceOf(User::class, $user2);

        $user = $this->objTable->find($user->id);
        self::assertInstanceOf(User::class, $user);

        $this->assertEquals($user->id, $user2->id);

        $this->assertTrue(is_numeric($user->id));
        $this->assertTrue(is_numeric($user->email_id));

        $this->assertTrue(is_numeric($user->Phonenumber[0]->entity_id));
        $this->assertCount(4, $user->Phonenumber);
        $this->assertEquals(2, $user->Group->count());

        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);

        $pf = $this->connection->getTable('Phonenumber');

        $this->assertInstanceOf(Doctrine_Collection::class, $user->Phonenumber);
        $this->assertTrue($user->Phonenumber->count() == 3);

        $coll = new Doctrine_Collection($pf);

        $user->Phonenumber = $coll;
        $this->assertTrue($user->Phonenumber->count() == 0);

        $this->connection->flush();
        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);

        $this->assertEquals(0, $user->Phonenumber->count());

        // ADDING REFERENCES

        $user->Phonenumber[0]->phonenumber = '123 123';
        $this->assertTrue(is_numeric($user->Phonenumber[0]->entity_id));

        $user->Phonenumber[1]->phonenumber = '123 123';
        $this->connection->flush();

        $this->assertEquals(2, $user->Phonenumber->count());

        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(2, $user->Phonenumber->count());

        $user->Phonenumber[3]->phonenumber = '123 123';
        $this->connection->flush();

        $this->assertEquals(3, $user->Phonenumber->count());
        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(3, $user->Phonenumber->count());

        // DELETING REFERENCES

        $user->Phonenumber->delete();

        $this->assertEquals(0, $user->Phonenumber->count());
        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(0, $user->Phonenumber->count());

        // ADDING REFERENCES WITH STRING KEYS

        $user->Phonenumber['home']->phonenumber = '123 123';
        $user->Phonenumber['work']->phonenumber = '444 444';

        $this->assertEquals(2, $user->Phonenumber->count());
        $this->connection->flush();

        $this->assertEquals(2, $user->Phonenumber->count());
        unset($user);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(2, $user->Phonenumber->count());

        // REPLACING ONE-TO-MANY REFERENCE

        unset($coll);
        $coll                      = new Doctrine_Collection($pf);
        $coll[0]->phonenumber      = '123 123';
        $coll['home']->phonenumber = '444 444';
        $coll['work']->phonenumber = '444 444';

        $user->Phonenumber = $coll;
        $this->connection->flush();
        $this->assertEquals(3, $user->Phonenumber->count());
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals(3, $user->Phonenumber->count());

        // ONE-TO-ONE REFERENCES

        $user->Email->address = 'drinker@drinkmore.info';
        $this->assertInstanceOf(Email::class, $user->Email);
        $this->connection->flush();
        $this->assertInstanceOf(Email::class, $user->Email);
        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('drinker@drinkmore.info', $user->Email->address);
        $id = $user->Email->id;

        // REPLACING ONE-TO-ONE REFERENCES

        $email = $this->connection->create('Email');
        self::assertInstanceOf(Email::class, $email);
        $email->address = 'absolutist@nottodrink.com';
        $user->Email    = $email;

        $this->assertInstanceOf(Email::class, $user->Email);
        $this->assertEquals('absolutist@nottodrink.com', $user->Email->address);
        $this->connection->flush();
        unset($user);

        $user = $this->objTable->find(5);
        self::assertInstanceOf(User::class, $user);
        $this->assertInstanceOf(Email::class, $user->Email);
        $this->assertEquals('absolutist@nottodrink.com', $user->Email->address);

        $emails = $this->connection->query("FROM Email WHERE Email.id = $id");
        //$this->assertEquals(count($emails),0);
    }

    public function testTransactions(): void
    {
        $this->connection->beginTransaction();
        $this->assertEquals(Doctrine_Transaction::STATE_ACTIVE, $this->connection->transaction->getState());
        $this->connection->commit();
        $this->assertEquals(Doctrine_Transaction::STATE_SLEEP, $this->connection->transaction->getState());

        $this->connection->beginTransaction();

        $user = $this->objTable->find(6);
        self::assertInstanceOf(User::class, $user);

        $user->name = 'Jack Daniels';
        $this->connection->flush();
        $this->connection->commit();
        $this->connection->clear();

        $user = $this->objTable->find(6);
        self::assertInstanceOf(User::class, $user);
        $this->assertEquals('Jack Daniels', $user->name);
    }
}
