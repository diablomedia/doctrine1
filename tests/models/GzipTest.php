<?php

/**
 * @property int|string|null $id
 * @property string|null $gzip
 */
class GzipTest extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('gzip', 'gzip', 100000);
    }
}
