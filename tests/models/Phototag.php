<?php
/**
 * @property int|string|null $photo_id
 * @property int|string|null $tag_id
 */
class Phototag extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('photo_id', 'integer', 11, array('primary' => true));
        $this->hasColumn('tag_id', 'integer', 11, array('primary' => true));
    }
}
