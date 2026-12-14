<?php
/**
 * @property int|string|null $id
 * @property Account $Account
 * @property Email $Email
 * @property Doctrine_Collection $Entity
 * @property Doctrine_Collection $Phonenumber
 * @property int|string|null $created
 * @property int|string|null $email_id
 * @property string|null $loginname
 * @property string|null $name
 * @property string|null $password
 * @property int|string|null $type
 * @property int|string|null $updated
 */
class Entity extends Doctrine_Record
{
    public function setUp()
    {
        $this->hasOne('Email', array('local' => 'email_id', 'onDelete' => 'CASCADE'));
        $this->hasMany('Phonenumber', array('local' => 'id', 'foreign' => 'entity_id'));
        $this->hasOne('Account', array('foreign' => 'entity_id', 'onDelete' => 'CASCADE'));
        $this->hasMany('Entity', array('local' => 'entity1',
            'refClass'                         => 'EntityReference',
            'foreign'                          => 'entity2',
            'equal'                            => true));
    }
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 20, array('autoincrement', 'primary'));
        $this->hasColumn('name', 'string', 50);
        $this->hasColumn('loginname', 'string', 20, array('unique'));
        $this->hasColumn('password', 'string', 16);
        $this->hasColumn('type', 'integer', 1);
        $this->hasColumn('created', 'integer', 11);
        $this->hasColumn('updated', 'integer', 11);
        $this->hasColumn('email_id', 'integer');
        $this->setSubclasses(array('User' => array('type' => 0), 'Group' => array('type' => 1)));
    }
}
