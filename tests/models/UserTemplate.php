<?php

class UserTemplate extends Doctrine_Template
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string');
        $this->hasColumn('password', 'string');
    }
    public function setUp()
    {
        $this->hasMany('GroupTemplate as Group', ['local'    => 'user_id',
            'foreign'  => 'group_id',
            'refClass' => 'GroupUserTemplate']);
        $this->hasMany('EmailTemplate as Email', ['local'   => 'id',
            'foreign' => 'user_id']);
    }

    public function foo(): string
    {
        return 'foo';
    }
}
class EmailTemplate extends Doctrine_Template
{
    public function setTableDefinition()
    {
        $this->hasColumn('address', 'string');
        $this->hasColumn('user_id', 'integer');
    }
    public function setUp()
    {
        $this->hasOne('UserTemplate as User', ['local'   => 'user_id',
            'foreign' => 'id']);
    }
}
class GroupTemplate extends Doctrine_Template
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string');
    }
    public function setUp()
    {
        $this->hasMany('UserTemplate as User', ['local'    => 'user_id',
            'foreign'  => 'group_id',
            'refClass' => 'GroupUserTemplate']);
    }
}
class GroupUserTemplate extends Doctrine_Template
{
    public function setTableDefinition()
    {
        $this->hasColumn('user_id', 'integer');
        $this->hasColumn('group_id', 'integer');
    }
}
