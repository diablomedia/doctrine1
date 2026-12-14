<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1323TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables   = array();
        $this->tables[] = 'T1323User';
        $this->tables[] = 'T1323UserReference';
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function resetData(): void
    {
        $q = Doctrine_Query::create();
        $q->delete()->from('T1323UserReference')->execute();
        $q = Doctrine_Query::create();
        $q->delete()->from('T1323User')->execute();

        $m       = new T1323User();
        $m->name = 'Mother';
        $m->save();
        $f       = new T1323User();
        $f->name = 'Father';
        $f->save();
        $s       = new T1323User();
        $s->name = 'Son';
        $s->save();
        $d       = new T1323User();
        $d->name = 'Daughter';
        $d->save();
        $gf       = new T1323User();
        $gf->name = 'Grandfather';
        $gf->save();
        $gm       = new T1323User();
        $gm->name = 'Grandmother';
        $gm->save();

        $f->Children[] = $s;
        $f->Children[] = $d;

        $f->Parents[] = $gf;
        $f->Parents[] = $gm;

        $f->save();

        $m->Children[] = $s;
        $m->Children[] = $d;

        $m->save();
    }

    public function testRelationsAreCorrect(): void
    {
        $this->resetData();

        $f          = Doctrine_Core::getTable('T1323User')->findOneByName('Father');
        $childLinks = $f->childLinks;
        self::assertInstanceOf(Doctrine_Collection::class, $childLinks);
        $this->assertCount(2, $childLinks);
        $this->assertEquals($f->id, $childLinks[0]->parent_id);
        $this->assertEquals($f->id, $childLinks[1]->parent_id);

        $parentLinks = $f->parentLinks;
        self::assertInstanceOf(Doctrine_Collection::class, $parentLinks);
        $this->assertCount(2, $parentLinks);
        $this->assertEquals($f->id, $parentLinks[0]->child_id);
        $this->assertEquals($f->id, $parentLinks[1]->child_id);

        $m          = Doctrine_Core::getTable('T1323User')->findOneByName('Mother');
        $childLinks = $m->childLinks;
        self::assertInstanceOf(Doctrine_Collection::class, $childLinks);
        $this->assertCount(2, $childLinks);
        $this->assertEquals($m->id, $childLinks[0]->parent_id);
        $this->assertEquals($m->id, $childLinks[1]->parent_id);

        $parentLinks = $m->parentLinks;
        $this->assertCount(0, $parentLinks);

        $s          = Doctrine_Core::getTable('T1323User')->findOneByName('Son');
        $childLinks = $s->childLinks;
        $this->assertCount(0, $childLinks);
        $parentLinks = $s->parentLinks;
        self::assertInstanceOf(Doctrine_Collection::class, $parentLinks);
        $this->assertCount(2, $parentLinks);
        $this->assertEquals($s->id, $parentLinks[0]->child_id);
        $this->assertEquals($s->id, $parentLinks[1]->child_id);

        $d          = Doctrine_Core::getTable('T1323User')->findOneByName('Daughter');
        $childLinks = $d->childLinks;
        $this->assertCount(0, $childLinks);
        $parentLinks = $d->parentLinks;
        self::assertInstanceOf(Doctrine_Collection::class, $parentLinks);
        $this->assertCount(2, $parentLinks);
        $this->assertEquals($d->id, $parentLinks[0]->child_id);
        $this->assertEquals($d->id, $parentLinks[1]->child_id);

        $gm         = Doctrine_Core::getTable('T1323User')->findOneByName('Grandmother');
        $childLinks = $gm->childLinks;
        self::assertInstanceOf(Doctrine_Collection::class, $childLinks);
        $this->assertCount(1, $childLinks);
        $this->assertEquals($gm->id, $childLinks[0]->parent_id);
        $parentLinks = $gm->parentLinks;
        $this->assertCount(0, $parentLinks);

        $gf         = Doctrine_Core::getTable('T1323User')->findOneByName('Grandfather');
        $childLinks = $gf->childLinks;
        self::assertInstanceOf(Doctrine_Collection::class, $childLinks);
        $this->assertCount(1, $childLinks);
        $this->assertEquals($gf->id, $childLinks[0]->parent_id);
        $parentLinks = $gf->parentLinks;
        $this->assertCount(0, $parentLinks);
    }

    /**
     * this test will fail
     */
    public function testWithShow(): void
    {
        $this->resetData();

        T1323User::showAllRelations();
        $this->runTests();
    }

    /**
     * this test will pass
     */
    public function testWithoutShow(): void
    {
        $this->resetData();

        $this->runTests();
    }


    public function runTests(): void
    {

        // change "Father"'s name...
        $f       = Doctrine_Core::getTable('T1323User')->findOneByName('Father');
        $f->name = 'Dad';
        $f->save();

        /*  just playing; makes no difference:
            remove "Dad"'s relation to "Son"... */
        //$s = Doctrine_Core::getTable("T1323User")->findOneByName("Son");
        //$f->unlink("Children", array($s->id));
        //$f->save();

        $this->conn->clear();
        $relations = Doctrine_Core::getTable('T1323UserReference')->findAll();
        $this->assertCount(6, $relations);
        foreach ($relations as $relation) {
            /*  never directly touched any relation; so no user should have
                himself as parent or child */
            $this->assertNotEquals($relation->parent_id, $relation->child_id);
        }
    }
}



/**
 * @property Doctrine_Collection $Children
 * @property Doctrine_Collection $Parents
 * @property string|null $name
 */
class T1323User extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 30);
    }

    public function setUp()
    {
        $this->hasMany('T1323User as Parents', array('local'            => 'child_id',
                                                'foreign'               => 'parent_id',
                                                'refClass'              => 'T1323UserReference',
                                                'refClassRelationAlias' => 'childLinks',
                                                ));

        $this->hasMany('T1323User as Children', array('local'            => 'parent_id',
                                                 'foreign'               => 'child_id',
                                                 'refClass'              => 'T1323UserReference',
                                                 'refClassRelationAlias' => 'parentLinks',
                                                 ));
    }

    /**
     * just a little function to show all users and their relations
     */
    public static function showAllRelations(): void
    {
        $users = Doctrine_Core::getTable('T1323User')->findAll();

        //echo "=========================================<br/>".PHP_EOL;
        //echo "list of all existing users and their relations:<br/> ".PHP_EOL;
        //echo "=========================================<br/><br/>".PHP_EOL.PHP_EOL;

        foreach ($users as $user) {
            $parents  = $user->Parents;
            $children = $user->Children;

            /*echo "user: ";
            echo $user->name;
            echo PHP_EOL."<br/>";

            echo "parents:";
            echo PHP_EOL."<br/>";
            foreach ($parents as $parent) {
                echo $parent->name;
                echo PHP_EOL."<br/>";
            }
            echo PHP_EOL."<br/>";

            echo "children:";
            echo PHP_EOL."<br/>";
            foreach ($children as $child) {
                echo $child->name;
                echo PHP_EOL."<br/>";
            }
            echo PHP_EOL."<br/>";
            echo "--------------".PHP_EOL."<br/>";
            echo PHP_EOL."<br/>";*/
        }
    }
}

class T1323UserReference extends Doctrine_Record
{
    public function setTableDefinition()
    {
        //$this->hasColumn('id', 'integer', null, array('primary' => true, 'autoincrement' => true));
        $this->hasColumn('parent_id', 'integer', null, array('primary' => true));
        $this->hasColumn('child_id', 'integer', null, array('primary' => true));
    }
}
