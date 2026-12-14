<?php
#[\PHPUnit\Framework\Attributes\Group('behaviors')]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_SluggableTestCase extends Doctrine_UnitTestCase
{
    // Each scenario uses a different mapping, sometimes for the same table.
    public function prepareTables(string ...$models): void
    {
        $this->tables = $models;
        if ($models) {
            parent::prepareTables();
        }
    }

    public function prepareData(): void
    {
    }

    public function testSluggableWithNoFieldsNoGetUniqueSlugMethod(): void
    {
        $this->prepareTables(SluggableItem::class);
        $item       = new SluggableItem();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('result-of-to-string', $item->slug);
    }

    public function testSSluggableWithNoFieldsOptionButGetUniqueSlugMethod(): void
    {
        $this->prepareTables(SluggableItem1::class);
        $item       = new SluggableItem1();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('result-of-to-get-unique-slug', $item->slug);
    }

    public function testSluggableWithFieldsOption(): void
    {
        $this->prepareTables(SluggableItem2::class);
        $item       = new SluggableItem2();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('my-item', $item->slug);
        $item       = new SluggableItem2();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('my-item-1', $item->slug);
        $itemTable = Doctrine_Core::getTable('SluggableItem2');
        $this->assertIsArray($index = $itemTable->getIndex('my_item2_sluggable'));
        $this->assertEquals('unique', $index['type']);
        $this->assertEquals(array('slug'), $index['fields']);
    }

    public function testSluggableUniqueSlugOnUpdate(): void
    {
        $this->prepareTables(SluggableItem2::class);
        $item       = new SluggableItem2();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('my-item', $item->slug);
        $item       = new SluggableItem2();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('my-item-1', $item->slug);
        $item->slug = 'New slug';
        $item->save();
        $this->assertEquals('New slug', $item->slug);
    }

    public function testSluggableWithMultipleFieldsOption(): void
    {
        $this->prepareTables(SluggableItem4::class);
        $item       = new SluggableItem4();
        $item->name = 'My item';
        $item->ref  = 'My ref';
        $item->save();
        $this->assertEquals('my-item-my-ref', $item->slug);
        $item       = new SluggableItem4();
        $item->name = 'My item';
        $item->ref  = 'My ref';
        $item->save();
        $this->assertEquals('my-item-my-ref-1', $item->slug);
    }

    public function testSluggableWithFieldsAndNonUniqueOptions(): void
    {
        $this->prepareTables(SluggableItem3::class);
        $item       = new SluggableItem3();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('my-item', $item->slug);
        $item       = new SluggableItem3();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('my-item', $item->slug);
    }

    public function testSluggableWithUniqueByOption(): void
    {
        $this->prepareTables(SluggableItem5::class);
        $item          = new SluggableItem5();
        $item->name    = 'My item';
        $item->user_id = 1;
        $item->save();
        $this->assertEquals('my-item', $item->slug);
        $item          = new SluggableItem5();
        $item->name    = 'My item';
        $item->user_id = 2;
        $item->save();
        $this->assertEquals('my-item', $item->slug);
        $item          = new SluggableItem5();
        $item->name    = 'My item';
        $item->user_id = 1;
        $item->save();
        $this->assertEquals('my-item-1', $item->slug);
        $itemTable = Doctrine_Core::getTable('SluggableItem5');
        $this->assertIsArray($index = $itemTable->getIndex('my_item5_sluggable'));
        $this->assertEquals('unique', $index['type']);
        $this->assertEquals(array('slug', 'user_id'), $index['fields']);
    }

    public function testSluggableWithUniqueByOptionAndNullValue(): void
    {
        $this->prepareTables(SluggableItem5::class);
        $item       = new SluggableItem5();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('my-item', $item->slug);
        $item       = new SluggableItem5();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('my-item-1', $item->slug);
        $item          = new SluggableItem5();
        $item->name    = 'My item';
        $item->user_id = 1;
        $item->save();
        $this->assertEquals('my-item', $item->slug);
    }

    public function testSluggableWithMultipleUniqueByOption(): void
    {
        $this->prepareTables(SluggableItem6::class);
        $item             = new SluggableItem6();
        $item->name       = 'My item';
        $item->user_id    = 1;
        $item->account_id = 1;
        $item->save();
        $this->assertEquals('my-item', $item->slug);
        $item             = new SluggableItem6();
        $item->name       = 'My item';
        $item->user_id    = 1;
        $item->account_id = 2;
        $item->save();
        $this->assertEquals('my-item', $item->slug);
        $item             = new SluggableItem6();
        $item->name       = 'My item';
        $item->user_id    = 1;
        $item->account_id = 2;
        $item->save();
        $this->assertEquals('my-item-1', $item->slug);
    }

    public function testSluggableWithFieldsOptionAndNoIndex(): void
    {
        $this->prepareTables(SluggableItem7::class);
        $itemTable = Doctrine_Core::getTable('SluggableItem7');
        $this->assertFalse($itemTable->getIndex('sluggable'));
    }

    public function testSluggableUniqueSlugOnUpdateWithOptioncanUpdateSlug(): void
    {
        $this->prepareTables(SluggableItem8::class);
        $item       = new SluggableItem8();
        $item->name = 'My item';
        $item->save();
        $this->assertEquals('my-item', $item->slug);
        $item1       = new SluggableItem8();
        $item1->name = 'My item';
        $item1->save();
        $this->assertEquals('my-item-1', $item1->slug);
        $item1->slug = 'New slug';
        $item1->save();
        $this->assertEquals('new-slug', $item1->slug);
        $item1->slug = 'My item';
        $item1->save();
        $this->assertEquals('my-item-1', $item1->slug);
        $item1->name = 'New name';
        $item1->save();
        $this->assertEquals('new-name', $item1->slug);
    }

    public function testSluggableWithSoftDeleteFailWithSameSlug(): void
    {
        $this->prepareTables(SluggableItem9::class);
        Doctrine_Manager::getInstance()->setAttribute(Doctrine_Core::ATTR_USE_DQL_CALLBACKS, true);

        $item0       = new SluggableItem9();
        $item0->name = 'test';
        $item0->save();
        $this->assertEquals('test', $item0->slug);

        $item0->delete();
        $this->conn->clear();

        $this->assertEquals(0, Doctrine_Query::create()->from('SluggableItem9')->count());

        $item1       = new SluggableItem9();
        $item1->name = 'test';
        $item1->save();
        $this->assertEquals('test-1', $item1->slug);
        $this->assertSame(array('test', 'test-1'), $this->conn->fetchColumn('SELECT slug FROM my_item9 ORDER BY id'));
        $this->conn->clear();
        $this->assertSame('test-1', $this->conn->queryOne('FROM SluggableItem9')->slug);
    }

    public function testSluggableWithColumAggregationInheritance(): void
    {
        $this->prepareTables(SluggableItem10::class);
        $item       = new SluggableItem11();
        $item->name = 'My item';
        $item->save();
        $item1       = new SluggableItem12();
        $item1->name = 'My item';
        $item1->save();
        // since this two items resides in the same table, they should not have the same slug
        $this->assertNotEquals($item1->slug, $item->slug);
    }

    public function testSluggableWithColumAggregationInheritanceAndUniquByType(): void
    {
        $this->prepareTables(SluggableItem15::class);
        $item       = new SluggableItem16();
        $item->name = 'My item';
        $item->save();
        $item1       = new SluggableItem17();
        $item1->name = 'My item';
        $item1->save();
        $this->assertEquals($item1->slug, $item->slug);
    }

    public function testSluggableWithConcreteInheritance(): void
    {
        $this->prepareTables(SluggableItem2::class, SluggableItem13::class, SluggableItem14::class);
        $item       = new SluggableItem13();
        $item->name = 'My item';
        $item->save();
        $item1       = new SluggableItem14();
        $item1->name = 'My item';
        $item1->save();
        // this two slugs is in different tables so they should be equal
        $this->assertEquals($item->slug, $item1->slug);
        $item2       = new SluggableItem14();
        $item2->name = 'My item';
        $item2->save();
        $this->assertNotEquals($item2->slug, $item1->slug);
    }
}

// Model with no fields option and no getUniqueSlug, but __toString method
/**
 * @property string|null $name
 * @property string $slug
 */
class SluggableItem extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item');
        $this->hasColumn('name', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('Sluggable', array('unique' => true));
    }

    public function __toString()
    {
        return 'result-of-to-string';
    }
}

// Model with no fields option but getUniqueSlug method
/**
 * @property string|null $name
 * @property string $slug
 */
class SluggableItem1 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item1');
        $this->hasColumn('name', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('Sluggable', array('unique' => true));
    }

    public function __toString()
    {
        return 'result-of-to-string';
    }

    public function getUniqueSlug(): string
    {
        return 'result-of-to-get-unique-slug';
    }
}

// Model with fields option
/**
 * @property string|null $name
 * @property string $slug
 */
class SluggableItem2 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item2');
        $this->hasColumn('name', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('Sluggable', array('unique' => true,
                                        'fields' => array('name')));
    }
}

// Model with fields option and non unique option
/**
 * @property string|null $name
 * @property string $slug
 */
class SluggableItem3 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item3');
        $this->hasColumn('name', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('Sluggable', array('unique' => false,
                                        'fields' => array('name')));
    }
}

// Model with multiple fields option
/**
 * @property string|null $name
 * @property string|null $ref
 * @property string $slug
 */
class SluggableItem4 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item4');
        $this->hasColumn('name', 'string', 50);
        $this->hasColumn('ref', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('Sluggable', array('unique' => true,
                                        'fields' => array('name', 'ref')));
    }
}

// Model with fields and  uniqueBy option
/**
 * @property string|null $name
 * @property string $slug
 * @property int|string|null $user_id
 */
class SluggableItem5 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item5');
        $this->hasColumn('name', 'string', 50);
        $this->hasColumn('user_id', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('Sluggable', array('fields'     => array('name'),
                                          'uniqueBy' => array('user_id'),
                                          'unique'   => true,
        ));
    }
}

// Model with fields and multiple uniqueBy option
/**
 * @property int|string|null $account_id
 * @property string|null $name
 * @property string $slug
 * @property int|string|null $user_id
 */
class SluggableItem6 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item6');
        // Make sure this works the same with a column that is not named id
        $this->hasColumn('iid', 'integer', null, array('primary' => true, 'autoincrement' => true));
        $this->hasColumn('name', 'string', 50);
        $this->hasColumn('user_id', 'string', 50);
        $this->hasColumn('account_id', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('Sluggable', array('fields'     => array('name'),
                                          'uniqueBy' => array('user_id', 'account_id'),
                                          'unique'   => true,
        ));
    }
}

// Model with fields option and no index
class SluggableItem7 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item2');
        $this->hasColumn('name', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('Sluggable', array('fields'      => array('name'),
                                        'uniqueIndex' => false,
                                        'unique'      => true));
    }
}

// Model with fields option and canUpdateSlug option
/**
 * @property string|null $name
 * @property string $slug
 */
class SluggableItem8 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item8');
        $this->hasColumn('name', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();
        $this->actAs('Sluggable', array('unique'    => true,
                                        'fields'    => array('name'),
                                        'canUpdate' => true));
    }
}

// Model usage with mixing of SoftDelete
/**
 * @property string|null $name
 * @property string $slug
 */
class SluggableItem9 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item9');
        $this->hasColumn('name', 'string', 50);
    }

    public function setUp()
    {
        parent::setUp();

        $this->actAs('SoftDelete');
        $this->actAs('Sluggable', array('unique'      => true,
                                        'uniqueIndex' => true,
                                        'fields'      => array('name')));
    }
}

// A fiew models using column aggerigation inheritance
// That inherits form an abstract class
/**
 * @property string|null $name
 */
abstract class SluggableItem10Abstract extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item10');
        $this->hasColumn('name', 'string', 50);
        $this->hasColumn('type', 'integer', 1);
        $this->setSubclasses(array('SluggableItem11' => array('type' => 0), 'SluggableItem12' => array('type' => 1)));
    }
    public function setUp()
    {
        parent::setUp();

        $this->actAs('Sluggable', array('unique'  => true,
                                    'uniqueIndex' => true,
                                    'fields'      => array('name'),
                                    ));
    }
}

class SluggableItem10 extends SluggableItem10Abstract
{
}

// Two classes that extends SluggableItem10 using column aggregation
/**
 * @property string $slug
 */
class SluggableItem11 extends SluggableItem10
{
    public function setUp()
    {
        parent::setUp();
    }
}

/**
 * @property string $slug
 */
class SluggableItem12 extends SluggableItem10
{
    public function setUp()
    {
        parent::setUp();
    }
}

// Two classes extending SluggableItem2 using concrete inheritance
/**
 * @property string $slug
 */
class SluggableItem13 extends SluggableItem2
{
    public function setTableDefinition()
    {
        parent::setTableDefinition();
        $this->setTableName('my_item13');
        $this->hasColumn('content', 'string', 300);
    }
}

/**
 * @property string $slug
 */
class SluggableItem14 extends SluggableItem2
{
    public function setTableDefinition()
    {
        parent::setTableDefinition();
        $this->setTableName('my_item14');
        $this->hasColumn('content', 'string', 300);
    }
}

// A fiew models using column aggerigation inheritance and uniqueBy type
/**
 * @property string|null $name
 */
class SluggableItem15 extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('my_item15');
        $this->hasColumn('name', 'string', 50);
        $this->hasColumn('type', 'integer', 1);
        $this->setSubclasses(array('SluggableItem16' => array('type' => 0), 'SluggableItem17' => array('type' => 1)));
    }

    public function setUp()
    {
        parent::setUp();

        $this->actAs('Sluggable', array('unique'  => true,
                                    'uniqueIndex' => true,
                                    'uniqueBy'    => array('type'),
                                    'fields'      => array('name'),
                                    ));
    }
}

// Two classes that extends SluggableItem15 using column aggregation
/**
 * @property string $slug
 */
class SluggableItem16 extends SluggableItem15
{
    public function setUp()
    {
        parent::setUp();
    }
}

/**
 * @property string $slug
 */
class SluggableItem17 extends SluggableItem15
{
    public function setUp()
    {
        parent::setUp();
    }
}
