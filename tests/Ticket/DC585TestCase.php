<?php

/**
 * Doctrine_Ticket_585_TestCase
 *
 * @package     Doctrine
 * @author      Jay Klehr <jay@diablomedia.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_DC585TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_QUOTE_IDENTIFIER, true);
        $this->tables = array('DC585Site', 'DC585PlaceholderValues', 'DC585Placeholder', 'DC585Page', 'DC585PagesPlaceholders');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $site       = new DC585Site();
        $site->id   = '1';
        $site->name = 'Test Site';
        $site->save();

        $placeholder              = new DC585Placeholder();
        $placeholder->id          = 1;
        $placeholder->placeholder = 'test';
        $placeholder->save();

        $value                 = new DC585PlaceholderValues();
        $value->site_id        = $site->id;
        $value->placeholder_id = $placeholder->id;
        $value->value          = 'sample';
        $value->save();
    }

    public function testExtraQuotesArentAddedToIdentifiers(): void
    {
        // SQLite quotes explicit field aliases twice (#476).
        $projection = $this->conn instanceof Doctrine_Connection_Sqlite
            ? 'pv.value, p.placeholder, pp.page_id'
            : 'pv.value as value, p.placeholder as placeholder, pp.page_id as page_id';
        $query = Doctrine_Query::create()
            ->select($projection)
            ->from('DC585PlaceholderValues pv')
            ->leftJoin('pv.DC585Placeholder p')
            ->leftJoin('p.DC585PagesPlaceholders pp')
            ->andWhere('pv.site_id = ?', 1);

        $quote = $this->conn->identifier_quoting['start'];
        $this->assertStringNotContainsString(str_repeat($quote, 3), $query->getSqlQuery());
        $this->assertSame(array('sample'), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'value'));
    }
}

/**
 * @property string|null $id
 * @property string|null $name
 */
class DC585Site extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('Sites');
        $this->hasColumn('id', 'string', 8, array(
             'type'          => 'string',
             'fixed'         => 0,
             'unsigned'      => false,
             'primary'       => true,
             'autoincrement' => false,
             'length'        => '8',
             ));
        $this->hasColumn('name', 'string', 255, array(
             'type'          => 'string',
             'fixed'         => 0,
             'unsigned'      => false,
             'primary'       => false,
             'notnull'       => true,
             'autoincrement' => false,
             'length'        => '255',
             ));
    }

    public function setUp()
    {
        parent::setUp();
        $this->hasMany('DC585PlaceholderValues as Placeholders', array(
             'local'   => 'id',
             'foreign' => 'site_id'));
    }
}

/**
 * @property int|string|null $placeholder_id
 * @property string|null $site_id
 * @property string|null $value
 */
class DC585PlaceholderValues extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('Placeholders_Values');
        $this->hasColumn('id', 'integer', 4, array(
             'type'          => 'integer',
             'fixed'         => 0,
             'unsigned'      => true,
             'primary'       => true,
             'autoincrement' => true,
             'length'        => '4',
             ));
        $this->hasColumn('site_id', 'string', 8, array(
             'type'          => 'string',
             'fixed'         => 0,
             'unsigned'      => false,
             'primary'       => false,
             'notnull'       => true,
             'autoincrement' => false,
             'length'        => '8',
             ));
        $this->hasColumn('placeholder_id', 'integer', 4, array(
             'type'          => 'integer',
             'fixed'         => 0,
             'unsigned'      => true,
             'primary'       => false,
             'notnull'       => true,
             'autoincrement' => false,
             'length'        => '4',
             ));
        $this->hasColumn('value', 'string', null, array(
             'type'          => 'string',
             'fixed'         => 0,
             'unsigned'      => false,
             'primary'       => false,
             'notnull'       => true,
             'autoincrement' => false,
             'length'        => '',
             ));
    }

    public function setUp()
    {
        parent::setUp();
        $this->hasOne('DC585Site', array(
             'local'   => 'site_id',
             'foreign' => 'id'));

        $this->hasOne('DC585Placeholder', array(
             'local'   => 'placeholder_id',
             'foreign' => 'id'));
    }
}

class DC585Page extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('Pages');
        $this->hasColumn('id', 'string', 8, array(
             'type'          => 'string',
             'fixed'         => 0,
             'unsigned'      => false,
             'primary'       => true,
             'autoincrement' => false,
             'length'        => '8',
             ));
        $this->hasColumn('name', 'string', 255, array(
             'type'          => 'string',
             'fixed'         => 0,
             'unsigned'      => false,
             'primary'       => false,
             'notnull'       => true,
             'autoincrement' => false,
             'length'        => '255',
             ));
    }

    public function setUp()
    {
        parent::setUp();
        $this->hasMany('DC585Placeholder as Placeholders', array(
             'refClass' => 'DC585PagesPlaceholders',
             'local'    => 'page_id',
             'foreign'  => 'placeholder_id'));
    }
}

/**
 * @property int|string|null $id
 * @property string|null $placeholder
 */
class DC585Placeholder extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('PlaceholderKeys');
        $this->hasColumn('id', 'integer', 4, array(
             'type'          => 'integer',
             'fixed'         => 0,
             'unsigned'      => true,
             'primary'       => true,
             'autoincrement' => true,
             'length'        => '4',
             ));
        $this->hasColumn('placeholder', 'string', 255, array(
             'type'          => 'string',
             'fixed'         => 0,
             'unsigned'      => false,
             'primary'       => false,
             'notnull'       => true,
             'autoincrement' => false,
             'length'        => '255',
             ));
    }

    public function setUp()
    {
        parent::setUp();
        $this->hasMany('DC585Page', array(
             'refClass' => 'DC585PagesPlaceholders',
             'local'    => 'placeholder_id',
             'foreign'  => 'page_id'));

        $this->hasMany('DC585PlaceholderValues', array(
             'local'   => 'id',
             'foreign' => 'placeholder_id'));
    }
}

class DC585PagesPlaceholders extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('Pages_Placeholders');
        $this->hasColumn('id', 'integer', 10, array(
             'type'          => 'integer',
             'fixed'         => 0,
             'unsigned'      => true,
             'primary'       => true,
             'autoincrement' => true,
             'length'        => '10',
             ));
        $this->hasColumn('page_id', 'string', 8, array(
             'type'          => 'string',
             'fixed'         => 0,
             'unsigned'      => false,
             'primary'       => true,
             'autoincrement' => false,
             'length'        => '8',
             ));
        $this->hasColumn('placeholder_id', 'integer', 4, array(
             'type'          => 'integer',
             'fixed'         => 0,
             'unsigned'      => true,
             'primary'       => false,
             'notnull'       => true,
             'autoincrement' => false,
             'length'        => '4',
             ));
    }

    public function setUp()
    {
        parent::setUp();
    }
}
