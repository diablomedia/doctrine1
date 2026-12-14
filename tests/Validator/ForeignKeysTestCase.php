<?php

#[\PHPUnit\Framework\Attributes\Group('validators')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Validator_ForeignKeysTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('TestPerson', 'TestAddress');

        parent::prepareTables();
    }

    public function testForeignKeyIsValidIfLocalRelationIsSet(): void
    {
        $person  = new TestPerson();
        $address = new TestAddress();

        $address->Person = $person;

        $table  = $address->getTable();
        $errors = $table->validateField('person_id', $address->person_id, $address);

        $this->assertEquals(0, $errors->count());
        $this->assertAssociationPersists($address);
    }

    public function testForeignKeyIsValidIfForeignRelationIsSet(): void
    {
        $person               = new TestPerson();
        $person->Addresses[0] = new TestAddress();

        $address = $person->Addresses[0];
        $table   = $address->getTable();
        $errors  = $table->validateField('person_id', $address->person_id, $address);

        $this->assertEquals(0, $errors->count());
        $this->assertAssociationPersists($person);
    }

    public function testSynchronizedForeignKeyIsValidIfLocalRelationIsSet(): void
    {
        $person = new TestPerson();
        $person->synchronizeWithArray(array('Addresses' => array(array())));

        $address = $person->Addresses[0];
        $table   = $address->getTable();

        $errors = $table->validateField('person_id', $address->person_id, $address);
        $this->assertEquals(0, $errors->count());
        $this->assertAssociationPersists($person);
    }

    public function testSynchronizedForeignKeyIsValidIfForeignRelationIsSet(): void
    {
        $address = new TestAddress();
        $address->synchronizeWithArray(array('Person' => array()));

        $table  = $address->getTable();
        $errors = $table->validateField('person_id', $address->person_id, $address);
        $this->assertEquals(0, $errors->count());
        $this->assertAssociationPersists($address);
    }

    private function assertAssociationPersists(TestPerson|TestAddress $root): void
    {
        $person             = $root instanceof TestPerson ? $root : $root->Person;
        $address            = $root instanceof TestAddress ? $root : $root->Addresses[0];
        $person->first_name = 'Alex';
        $address->street    = 'Main Street';
        $root->save();
        $this->conn->clear();

        $stored = $this->conn->getTable('TestAddress')->find($address->id);
        $this->assertInstanceOf(TestAddress::class, $stored);
        $this->assertSame('Main Street', $stored->street);
        $this->assertEquals($person->id, $stored->person_id);
        $this->assertSame('Alex', $stored->Person->first_name);
    }
}

/**
 * @property Doctrine_Collection $Addresses
 * @property int|string|null $id
 * @property string|null $first_name
 */
class TestPerson extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', null, array('primary' => true, 'notnull' => true, 'autoincrement' => true));
        $this->hasColumn('first_name', 'string');
        $this->hasColumn('last_name', 'string');
        $this->hasColumn('favorite_color_id', 'integer');
    }

    public function setUp()
    {
        $this->hasMany('TestAddress as Addresses', array('local' => 'id', 'foreign' => 'person_id'));
    }
}

/**
 * @property TestPerson $Person
 * @property int|string|null $person_id
 * @property string|null $street
 */
class TestAddress extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', null, array('primary' => true, 'notnull' => true, 'autoincrement' => true));
        $this->hasColumn('person_id', 'integer', null, array('notnull' => true));
        $this->hasColumn('street', 'string');
        $this->hasColumn('city', 'string');
        $this->hasColumn('state', 'string');
        $this->hasColumn('zip', 'string');
    }

    public function setUp()
    {
        $this->hasOne('TestPerson as Person', array('local' => 'person_id', 'foreign' => 'id'));
    }
}
