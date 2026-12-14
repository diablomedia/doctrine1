<?php
/**
 * @property int|string|null $id
 * @property Doctrine_Collection $Version
 * @property string|null $description
 */
class Package extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('description', 'string', 255);
    }

    public function setUp()
    {
        $this->hasMany('PackageVersion as Version', array('local' => 'id', 'foreign' => 'package_id', 'onDelete' => 'CASCADE'));
    }
}
