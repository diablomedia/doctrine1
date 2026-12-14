<?php
/**
 * @property Data_File $Data_File
 * @property string|null $name
 * @property int|string|null $id
 */
class File_Owner extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255);
    }
    public function setUp()
    {
        $this->hasOne('Data_File', array('local' => 'id', 'foreign' => 'file_owner_id'));
    }
}
