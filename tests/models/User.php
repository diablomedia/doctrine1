<?php

require_once('Entity.php');

// UserTable doesn't extend Doctrine_Table -> Doctrine_Connection
// won't initialize grouptable when Doctrine_Connection->getTable('User') is called
class UserTable extends Doctrine_Table
{
}

/**
 * @property Doctrine_Collection $Address
 * @property Doctrine_Collection $Album
 * @property Doctrine_Collection $Book
 * @property Doctrine_Collection $Group
 * @property Doctrine_Collection $Groupuser
 * @property Doctrine_Collection $Articles
 * @property Doctrine_Collection $ChildrenUsers
 * @property Doctrine_Collection $Friends
 * @property Doctrine_Collection $Groups
 * @property User $ParentUser
 * @property int $num_albums
 * @property int $num_books
 * @property int $pcount
 */
class User extends Entity
{
    public function setUp()
    {
        parent::setUp();
        $this->hasMany('Address', array(
            'local'    => 'user_id',
            'foreign'  => 'address_id',
            'refClass' => 'EntityAddress',
        ));
        $this->hasMany('Address as Addresses', array(
            'local'    => 'user_id',
            'foreign'  => 'address_id',
            'refClass' => 'EntityAddress',
        ));
        $this->hasMany('Album', array('local' => 'id', 'foreign' => 'user_id'));
        $this->hasMany('Book', array('local' => 'id', 'foreign' => 'user_id'));
        $this->hasMany('Group', array(
            'local'    => 'user_id',
            'foreign'  => 'group_id',
            'refClass' => 'Groupuser',
        ));
    }

    /** Custom validation */
    public function validate()
    {
        // Allow only one name!
        if ($this->name !== 'The Saint') {
            $this->errorStack()->add('name', 'notTheSaint');
        }
    }
    public function validateOnInsert()
    {
        if ($this->password !== 'Top Secret') {
            $this->errorStack()->add('password', 'pwNotTopSecret');
        }
    }
    public function validateOnUpdate()
    {
        if ($this->loginname !== 'Nobody') {
            $this->errorStack()->add('loginname', 'notNobody');
        }
    }
}
