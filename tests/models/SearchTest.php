<?php
/**
 * @property int|string|null $id
 * @property Doctrine_Collection $SearchTestIndex
 * @property string|null $content
 * @property string|null $title
 */
class SearchTest extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('title', 'string', 100);
        $this->hasColumn('content', 'string');
    }
    public function setUp()
    {
        $options = array('generateFiles' => false,
                         'fields'        => array('title', 'content'));

        $this->actAs('Searchable', $options);
    }
}
