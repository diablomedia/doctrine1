<?php
/**
 * @property int|string|null $id
 * @property string|null $name
 */
class Book extends Doctrine_Record
{
    public function setUp()
    {
        $this->hasMany('Author', array('local' => 'id', 'foreign' => 'book_id'));
        $this->hasOne('User', array('local'    => 'user_id',
                                    'foreign'  => 'id',
                                    'onDelete' => 'CASCADE'));
    }
    public function setTableDefinition()
    {
        $this->hasColumn('user_id', 'integer');
        $this->hasColumn('name', 'string', 20);
    }
}
