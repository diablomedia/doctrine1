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
 * Doctrine_ValidatorTestCase
 * TestCase for Doctrine's validation component.
 *
 * @todo More tests to cover the full interface of Doctrine_Validator_ErrorStack.
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('validators')]
class Doctrine_ValidatorTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = [
            ...self::USER_TABLES, 'ValidatorTest', 'ValidatorTest_Person', 'ValidatorTest_ClientModel',
            'ValidatorTest_ClientToAddressModel', 'ValidatorTest_AddressModel', 'BooleanTest',
            'Log_Entry', 'Log_Status',
        ];
        parent::prepareTables();
    }

    public function testDriverArgumentsDistinguishZeroFromMissing(): void
    {
        $driver = new Doctrine_Validator_Driver();
        $driver->setArg('min', 0);
        self::assertSame(0, $driver->__get('min'));
        self::assertNull($driver->__get('max'));
    }

    public function testCreditCardRejectsAnIncorrectCheckDigit(): void
    {
        $validator = new Doctrine_Validator_Creditcard();
        self::assertTrue($validator->validate('4111111111111111'));
        self::assertFalse($validator->validate('4111111111111112'));
    }

    public function testHtmlColorRequiresSixHexDigitsWithAnOptionalHash(): void
    {
        $validator = new Doctrine_Validator_HtmlColor();
        self::assertTrue($validator->validate('aB01fF'));
        self::assertTrue($validator->validate('#123456'));
        self::assertFalse($validator->validate('#fff'));
        self::assertFalse($validator->validate('12345g'));
    }

    public function testMinlengthAcceptsTheExactMinimumAndRejectsShorterValues(): void
    {
        $table = $this->conn->getTable('User');
        $table->setColumn('nickname', 'string', 20, ['minlength' => 3]);

        self::assertCount(1, $table->validateField('nickname', 'ab'));
        self::assertCount(0, $table->validateField('nickname', 'abc'));
        self::assertCount(0, $table->validateField('nickname', 'abcd'));
    }

    public function testReadonlyRejectsAFieldChangedToNull(): void
    {
        $user = new User();
        $user->name = 'original';
        $user->save();
        $validator = new Doctrine_Validator_Readonly();
        $validator->invoker = $user;
        $validator->field = 'name';

        self::assertTrue($validator->validate($user->name));
        $user->name = null;
        self::assertFalse($validator->validate($user->name));
    }

    public function testTimestampRejectsAnInvalidTimeOnAValidDate(): void
    {
        $validator = new Doctrine_Validator_Timestamp();
        self::assertTrue($validator->validate('2024-02-29 23:59:59'));
        self::assertFalse($validator->validate('2024-02-29 23:60:00'));
    }

    public function testUnsignedAcceptsZeroAndRejectsNegativeFractions(): void
    {
        $validator = new Doctrine_Validator_Unsigned();
        self::assertTrue($validator->validate('0'));
        self::assertTrue($validator->validate('0.1'));
        self::assertFalse($validator->validate('-0.1'));
    }

    public function testIsValidType(): void
    {
        $var = '123';
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'string'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'integer'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'float'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'array'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'object'));

        $var = 123;
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'string'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'integer'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'float'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'array'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'object'));

        $var = 123.12;
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'string'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'integer'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'float'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'array'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'object'));

        $var = '123.12';
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'string'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'integer'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'float'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'array'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'object'));

        $var = '';
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'string'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'integer'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'float'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'array'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'object'));

        $var = null;
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'string'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'integer'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'float'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'array'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'object'));

        $var = 'str';
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'string'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'integer'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'float'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'array'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'object'));

        $var = [];
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'string'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'integer'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'float'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'array'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'object'));

        $var = new Exception();
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'string'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'integer'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'float'));
        $this->assertFalse(Doctrine_Validator::isValidType($var, 'array'));
        $this->assertTrue(Doctrine_Validator::isValidType($var, 'object'));
    }

    public function testLengthValidationSkipsTypesWithoutACharacterLimit(): void
    {
        foreach (['timestamp' => '2026-01-01 00:00:00', 'integer' => '123', 'enum' => 'active', 'set' => 'a,b'] as $type => $value) {
            self::assertTrue(Doctrine_Validator::validateLength($value, $type, 1), $type);
            self::assertFalse(Doctrine_Validator::validateLength($value, 'string', 1), $type);
        }
    }

    public function testNumericTypesAcceptEquivalentStringRepresentations(): void
    {
        self::assertTrue(Doctrine_Validator::isValidType('00123', 'integer'));
        self::assertTrue(Doctrine_Validator::isValidType('12.50', 'decimal'));
        self::assertTrue(Doctrine_Validator::isValidType('1e3', 'float'));
        self::assertFalse(Doctrine_Validator::isValidType('12.50', 'integer'));
    }

    public function testValidateLengthForDecimalValues(): void
    {
        $this->assertTrue(Doctrine_Validator::validateLength('123.45', 'decimal', 5));
        $this->assertFalse(Doctrine_Validator::validateLength('123.45', 'decimal', 4));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testValidate2(): void
    {
        $test           = new ValidatorTest();
        $test->mymixed  = 'message';
        $test->myrange  = 1;
        $test->myregexp = '123a';

        $validator = new Doctrine_Validator();
        $validator->validateRecord($test);

        $stack = $test->errorStack();

        $this->assertInstanceOf(Doctrine_Validator_ErrorStack::class, $stack);

        $this->assertTrue(in_array('notnull', $stack['mystring']));
        $this->assertTrue(in_array('notblank', $stack['myemail2']));
        $this->assertTrue(in_array('range', $stack['myrange']));
        $this->assertTrue(in_array('regexp', $stack['myregexp']));
        $test->mystring = 'str';

        $test->save();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testValidate(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);

        $set = ['password'  => 'this is an example of too long password',
            'loginname' => 'this is an example of too long loginname',
            'name'      => 'valid name',
            'created'   => 'invalid'];
        $user->setArray($set);
        $email          = $user->Email;
        $email->address = 'zYne@invalid';

        $this->assertTrue($user->getModified() == $set);

        $validator = new Doctrine_Validator();
        $validator->validateRecord($user);


        $stack = $user->errorStack();

        $this->assertInstanceOf(Doctrine_Validator_ErrorStack::class, $stack);
        $this->assertTrue(in_array('length', $stack['loginname']));
        $this->assertTrue(in_array('length', $stack['password']));
        $this->assertTrue(in_array('type', $stack['created']));

        $validator->validateRecord($email);
        $stack = $email->errorStack();
        $this->assertTrue(in_array('email', $stack['address']));
        $email->address = 'arnold@example.com';

        $validator->validateRecord($email);
        $stack = $email->errorStack();

        $this->assertTrue(in_array('unique', $stack['address']));
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }

    /**
     * Tests the Email validator. (Doctrine_Validator_Email)
     */
    public function testIsValidEmail(): void
    {
        $validator = new Doctrine_Validator_Email();

        $this->assertFalse($validator->validate('example@example'));
        $this->assertFalse($validator->validate('example@@example'));
        $this->assertFalse($validator->validate('example@example.'));
        $this->assertFalse($validator->validate('example@e..'));

        $this->assertTrue($validator->validate('null+doctrine@pookey.co.uk'));
        $this->assertTrue($validator->validate('null@pookey.co.uk'));
        $this->assertTrue($validator->validate('null@pookey.com'));
        $this->assertTrue($validator->validate('null@users.doctrine.pengus.net'));
    }

    /**
     * Tests saving records with invalid attributes.
     */
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSave(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        try {
            $user->name = 'this is an example of too long name not very good example but an example nevertheless';
            $user->save();
            $this->fail('Expected validation to reject the user.');
        } catch (Doctrine_Validator_Exception $e) {
            $this->assertEquals(1, $e->count());
            $invalidRecords = $e->getInvalidRecords();
            $this->assertCount(1, $invalidRecords);
            $stack = $invalidRecords[0]->errorStack();
            $this->assertTrue(in_array('length', $stack['name']));
        }

        try {
            $user = $this->connection->create('User');
            self::assertInstanceOf(User::class, $user);
            $user->Email->address = 'jackdaniels@drinkmore.info...';
            $user->name           = 'this is an example of too long user name not very good example but an example nevertheless';
            $user->save();
            $this->fail();
        } catch (Doctrine_Validator_Exception $e) {
            $this->assertContains($user, $e->getInvalidRecords());
            $this->assertContains($user->Email, $e->getInvalidRecords());
            $emailStack = $user->Email->errorStack();
            $userStack  = $user->errorStack();
            $this->assertTrue(in_array('email', $emailStack['address']));
            $this->assertTrue(in_array('length', $userStack['name']));
        }

        $this->conn->clear();
        $reloaded = $this->objTable->find(4);
        self::assertInstanceOf(User::class, $reloaded);
        $this->assertSame('zYne', $reloaded->name);
        $this->assertCount(8, $this->objTable);
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }

    /**
     * Tests whether the validate() callback works correctly
     * in descendants of Doctrine_Record.
     */
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testValidationHooks(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);

        // Tests validate() and validateOnInsert()
        $user = new User();
        try {
            $user->name     = "I'm not The Saint";
            $user->password = '1234';
            $user->save();
            $this->fail('Expected validation to reject the user.');
        } catch (Doctrine_Validator_Exception $e) {
            $this->assertEquals(1, $e->count());
            $invalidRecords = $e->getInvalidRecords();
            $this->assertCount(1, $invalidRecords);

            $stack = $invalidRecords[0]->errorStack();

            $this->assertEquals(2, $stack->count());
            $this->assertTrue(in_array('notTheSaint', $stack['name']));  // validate() hook constraint
            $this->assertTrue(in_array('pwNotTopSecret', $stack['password'])); // validateOnInsert() hook constraint
        }

        // Tests validateOnUpdate()
        $user = $this->connection->getTable('User')->find(4);
        self::assertInstanceOf(User::class, $user);
        try {
            $user->name      = 'The Saint';  // Set correct name
            $user->password  = 'Top Secret'; // Set correct password
            $user->loginname = 'Somebody'; // Wrong login name!
            $user->save();
            $this->fail();
        } catch (Doctrine_Validator_Exception $e) {
            $invalidRecords = $e->getInvalidRecords();
            $this->assertCount(1, $invalidRecords);

            $stack = $invalidRecords[0]->errorStack();

            $this->assertEquals(1, $stack->count());
            $this->assertTrue(in_array('notNobody', $stack['loginname']));  // validateOnUpdate() hook constraint
        }

        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }

    /**
     * Tests whether the validateOnInsert() callback works correctly
     * in descendants of Doctrine_Record.
     */
    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testHookValidateOnInsert(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);

        $user           = new User();
        $user->password = '1234';

        try {
            $user->save();
            $this->fail();
        } catch (Doctrine_Validator_Exception $ex) {
            $errors = $user->errorStack();
            $this->assertTrue(in_array('pwNotTopSecret', $errors['password']));
        }

        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }

    /*
    public function testIssue()
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VLD, true);

        try {
            $person = new ValidatorTest_Person();
            $person->name = '';  // will raise a validation exception since name must be 'notblank'
            $person->is_football_player = true;

            $person->ValidatorTest_FootballPlayer->team_name = 'liverpool';
            $person->ValidatorTest_FootballPlayer->goals_count = 2;

            $person->save();
        }
        catch(Doctrine_Validator_Exception $e) {
            $this->fail("test");
            //var_dump($person->getErrorStack());
            //var_dump($person->ValidatorTest_FootballPlayer->getErrorStack());
        }

        $this->manager->setAttribute(Doctrine_Core::ATTR_VLD, false);
    }
    */

    // @todo move to a separate test file (tests/Validator/UniqueTestCase) .

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSetSameUniqueValueOnSameRecordThrowsNoException(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);

        $r             = new ValidatorTest_Person();
        $r->identifier = '1234';
        $r->save();

        $r = $this->connection->getTable('ValidatorTest_Person')->findAll()->getFirst();
        self::assertInstanceOf(ValidatorTest_Person::class, $r);
        $r->identifier = 1234;
        $r->save();

        $r->delete(); // clean up

        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
        $this->assertFalse($r->exists());
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSetSameUniqueValueOnDifferentRecordThrowsException(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);

        $r             = new ValidatorTest_Person();
        $r->identifier = '1234';
        $r->save();

        $r             = new ValidatorTest_Person();
        $r->identifier = 1234;
        try {
            $r->save();
            $this->fail('No validator exception thrown on unique validation.');
        } catch (Doctrine_Validator_Exception $e) {
            $this->assertContains('unique', $r->errorStack()['identifier']);
            $this->assertCount(1, $r->getTable());
        }

        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testValidManyToManyRelationPersists(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        $client             = new ValidatorTest_ClientModel();
        $client->short_name = 'test';
        $address            = $client->ValidatorTest_AddressModel[0];
        $address->address1  = '123 Main St';
        $address->address2  = 'Suite 1';
        $address->city      = 'Phoenix';
        $address->state     = 'AZ';
        $address->zip       = '85001';
        $client->save();

        $this->conn->clear();
        $stored = $client->getTable()->find($client->id);
        self::assertInstanceOf(ValidatorTest_ClientModel::class, $stored);
        $this->assertCount(1, $stored->ValidatorTest_AddressModel);
        $this->assertEquals($address->id, $stored->ValidatorTest_AddressModel[0]->id);
        $this->assertSame('85001', $stored->ValidatorTest_AddressModel[0]->zip);
    }

    // On MySQL, inserting the link with a null address_id masks the validation error.
    public function testValidationOnManyToManyRelations(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        try {
            $client                                       = new ValidatorTest_ClientModel();
            $client->short_name                           = 'test';
            $client->ValidatorTest_AddressModel[0]->state = 'az';
            $client->save();
            $this->fail();
        } catch (Doctrine_Validator_Exception $dve) {
            $s = $dve->getInvalidRecords();
            $this->assertCount(1, $dve->getInvalidRecords());
            $invalids = $dve->getInvalidRecords();
            //var_dump($invalids[0]->getErrorStack());
            //echo "<br/><br/>";
            //var_dump($invalids[1]->getErrorStack());
            $stack = $client->ValidatorTest_AddressModel[0]->getErrorStack();

            $this->assertTrue(in_array('notnull', $stack['address1']));
            $this->assertTrue(in_array('notblank', $stack['address1']));
            $this->assertTrue(in_array('notnull', $stack['address2']));
            $this->assertTrue(in_array('notnull', $stack['city']));
            $this->assertTrue(in_array('notblank', $stack['city']));
            $this->assertTrue(in_array('usstate', $stack['state']));
            $this->assertTrue(in_array('notnull', $stack['zip']));
            $this->assertTrue(in_array('notblank', $stack['zip']));
        }

        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testValidationFailureLeavesEarlierWritesForTheCallerToRollBack(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        $this->conn->beginTransaction();
        $client             = new ValidatorTest_ClientModel();
        $client->short_name = 'first';
        $client->save();
        $invalid             = new ValidatorTest_ClientModel();
        $invalid->short_name = '';
        try {
            $invalid->save();
            $this->fail('An empty client name should fail validation.');
        } catch (Doctrine_Validator_Exception $e) {
            $this->assertContains($invalid, $e->getInvalidRecords());
            $this->assertContains('notblank', $invalid->getErrorStack()['short_name']);
            $this->assertSame(1, $this->conn->getTransactionLevel());
            $this->assertSame(0, $this->conn->transaction->getInternalTransactionLevel());
            self::assertInstanceOf(PDO::class, $this->dbh);
            $this->assertTrue($this->dbh->inTransaction());
            $this->assertCount(1, $client->getTable());
        }

        $this->conn->rollback();
        $this->assertCount(0, $client->getTable());
        self::assertInstanceOf(PDO::class, $this->dbh);
        $this->assertFalse($this->dbh->inTransaction());
    }

    // MySQL attempts to insert the invalid address into the join table first (#417).
    public function testSaveInTransactionThrowsValidatorException(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        try {
            $this->conn->beginTransaction();
            $client                                       = new ValidatorTest_ClientModel();
            $client->short_name                           = 'test';
            $client->ValidatorTest_AddressModel[0]->state = 'az';
            $client->save();
            $this->fail('The invalid address should prevent saving the client.');
        } catch (Doctrine_Validator_Exception $dve) {
            $this->assertSame(1, $this->conn->getTransactionLevel());
            $this->assertSame(0, $this->conn->transaction->getInternalTransactionLevel());
            $this->conn->rollback();
            self::assertInstanceOf(PDO::class, $this->dbh);
            $this->assertFalse($this->dbh->inTransaction());
            $this->assertCount(0, $client->getTable());
            $this->assertCount(1, $dve->getInvalidRecords());
            $stack = $client->ValidatorTest_AddressModel[0]->getErrorStack();

            $this->assertTrue(in_array('notnull', $stack['address1']));
            $this->assertTrue(in_array('notblank', $stack['address1']));
            $this->assertTrue(in_array('notnull', $stack['address2']));
            $this->assertTrue(in_array('notnull', $stack['city']));
            $this->assertTrue(in_array('notblank', $stack['city']));
            $this->assertTrue(in_array('usstate', $stack['state']));
            $this->assertTrue(in_array('notnull', $stack['zip']));
            $this->assertTrue(in_array('notblank', $stack['zip']));
        }
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testSetBooleanWithNumericZeroOrOne(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);

        $test             = new BooleanTest();
        $test->is_working = '1';
        $test->save();
        $test->refresh();
        $this->assertTrue($test->is_working);

        $test             = new BooleanTest();
        $test->is_working = '0';
        $test->save();

        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
        $test->refresh();
        $this->assertFalse($test->is_working);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNoValidationOnExpressions(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);

        $entry        = new Log_Entry();
        $entry->stamp = new Doctrine_Expression('NOW()');
        $entry->save();

        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
        $this->assertTrue($entry->exists());
        $entry->refresh();
        $this->assertNotEmpty($entry->stamp);
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testValidationIsTriggeredOnFlush(): void
    {
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_ALL);
        $this->conn->clear();

        $r             = new ValidatorTest_Person();
        $r->identifier = '5678';
        $r->save();

        $r             = new ValidatorTest_Person();
        $r->identifier = 5678;
        try {
            $this->conn->flush();
            $this->fail('No validator exception thrown on unique validation, triggered by flush().');
        } catch (Doctrine_Validator_Exception $e) {
            $this->assertContains('unique', $r->errorStack()['identifier']);
            $this->assertCount(1, $r->getTable());
        }
        $this->manager->setAttribute(Doctrine_Core::ATTR_VALIDATE, Doctrine_Core::VALIDATE_NONE);
    }
}
