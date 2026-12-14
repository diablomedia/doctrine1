<?php
class CheckConstraintTest extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('price', 'decimal', 6, array('max' => 5000, 'min' => 100));
        $this->hasColumn('discounted_price', 'decimal', 6);
        $this->check('price > discounted_price');
    }
}
