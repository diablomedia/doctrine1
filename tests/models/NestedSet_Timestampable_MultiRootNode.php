<?php
/**
 * @property int $level
 * @property int $lft
 * @property string|null $name
 * @property int $rgt
 * @property int|string|null $root_id
 */
class NestedSet_Timestampable_MultiRootNode extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->actAs('NestedSet', array('hasManyRoots' => true, 'rootColumnName' => 'root_id'));
        $this->actAs('Timestampable');
        $this->hasColumn('name', 'string', 50, array('notnull'));
        $this->hasColumn('root_id', 'integer', 4);
    }
}
