<?php
/**
 * @property bool $deleted
 * @property string|null $name
 * @property string|null $something
 */
class SoftDeleteBCTest extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('soft_delete_bc_test');

        $this->hasColumn('name', 'string', 100, array('primary' => true));
        $this->hasColumn('something', 'string', '25', array('notnull' => true, 'unique' => true));
    }

    public function setUp()
    {
        $this->actAs('SoftDelete', array('name' => 'deleted', 'type' => 'boolean'));
    }
}
