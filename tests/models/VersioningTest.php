<?php
/**
 * @property string|null $name
 * @property int|string|null $version
 * @property int|string|null $id
 */
class VersioningTest extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string');
        $this->hasColumn('version', 'integer');
    }
    public function setUp()
    {
        $this->actAs('Versionable');
    }
}

/**
 * @property string|null $name
 * @property int|string|null $version
 */
class VersioningTest2 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string');
        $this->hasColumn('version', 'integer');
    }
    public function setUp()
    {
        $this->actAs('Versionable', array('auditLog' => false));
    }
}

class VersioningTest3 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string');
        $this->hasColumn('version', 'integer');
    }
    public function setUp()
    {
        $this->actAs('Versionable', array('tableName' => 'tbl_prefix_comments_version',
                                          'className' => 'VersioningTestClass'));
    }
}
