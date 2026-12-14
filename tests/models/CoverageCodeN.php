<?php
/**
 * @property int|string|null $code
 * @property string|null $description
 */
class CoverageCodeN extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('coverage_codes');
        $this->hasColumn('id', 'integer', 4, array('notnull' => true, 'primary' => true, 'autoincrement' => true));
        $this->hasColumn('code', 'integer', 4, array('notnull' => true, 'notblank' => true, 'unique' => true));
        $this->hasColumn('description', 'string', 4000, array(  'notnull' => true,  'notblank' => true,));
    }
}
