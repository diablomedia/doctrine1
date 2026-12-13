<?php
#[\PHPUnit\Framework\Attributes\Group('relation')]
class Doctrine_Relation_AccessTestCase extends Doctrine_UnitTestCase
{
    public function prepareData()
    {
        $this->conn->clear();
        $o1       = new File_Owner();
        $o1->name = 'owner1';
        $o2       = new File_Owner();
        $o2->name = 'owner2';

        $f1           = new Data_File();
        $f1->filename = 'file1';
        $f2           = new Data_File();
        $f2->filename = 'file2';
        $f3           = new Data_File();
        $f3->filename = 'file3';

        $o1->Data_File->filename = 'file4';

        // multiple left join branches test
        $us          = array();
        $us[1]       = new MyUser();
        $us[1]->name = 'user1';
        $this->connection->flush();
        // OneThings
        $onethings_gs = array(
            array(6,1)
        );
        $count = 1;
        foreach ($onethings_gs as $onething_g) {
            for ($i = $count;$i < $count + $onething_g[0];$i++) {
                $d       = new MyOneThing();
                $d->name = 'onething' . $i;
                if ($onething_g[1]) {
                    $us[$onething_g[1]]->MyOneThing->add($d);
                }
            }
            $count += $onething_g[0];
        }
        // OtherThings
        for ($i = 0;$i < 6;$i++) {
            $o       = new MyOtherThing();
            $o->name = 'otherthing' . $i;
            $us[1]->MyOtherThing->add($o);
        }
        // UserOneThings
        /* Doctrine assigns the foreign keys automatically
        $one_id_gs = array(
                    array(array(2,3,6,5,1), 1)
                    );
        foreach($one_id_gs as $one_ids) {
            foreach($one_ids[0] as $oid) {
                $od = new MyUserOneThing();
                $od->one_thing_id = $oid;
                $od->user_id = $one_ids[1];
            }
        }
        // UserOtherThings
        $oth_id_gs = array(
                    array(array(5,4), 1)
                    );
        foreach($oth_id_gs as $oth_ids) {
            foreach($oth_ids[0] as $oid) {
                $uo = new MyUserOtherThing();
                $uo->other_thing_id = $oid;
                $uo->user_id = $oth_ids[1];
            }
        }
         */
        $this->connection->flush();
        $this->connection->clear();
    }

    public function prepareTables()
    {
        $this->tables = array('Data_File', 'File_Owner','MyUser',
            'MyOneThing',
            'MyUserOneThing',
            'MyOtherThing',
            'MyUserOtherThing');
        parent::prepareTables();
    }

    public function testOneToOneAggregateRelationFetching(): void
    {
        $coll = $this->connection->query("FROM File_Owner.Data_File WHERE File_Owner.name = 'owner1'");
        $this->assertTrue(count($coll) == 1);
        $this->assertInstanceOf(Doctrine_Record::class, $coll[0]);

        $this->assertEquals(1, $coll[0]->id);
    }
    public function testAccessOneToOneFromForeignSide(): void
    {
        $check  = $this->connection->query("FROM File_Owner WHERE File_Owner.name = 'owner1'");
        $owner1 = $this->connection->query("FROM File_Owner.Data_File WHERE File_Owner.name = 'owner1'");
        $owner2 = $this->connection->query("FROM File_Owner.Data_File WHERE File_Owner.name = 'owner2'");
        $this->assertTrue(count($check) == 1);

        $this->assertTrue(count($owner2) == 1);

        $check  = $check[0];
        $owner1 = $owner1[0];
        $owner2 = $owner2[0];
        $this->assertEquals('owner1', $owner1->name);
        $this->assertEquals(1, $owner1->id);

        $check2 = $this->connection->query('FROM File_Owner WHERE File_Owner.id = ' . $owner1->get('id'));
        $this->assertCount(1, $check2);
        $check2 = $check2[0];
        $this->assertEquals('owner1', $check2->get('name'));

        $this->assertTrue(isset($owner1->Data_File));
        $this->assertFalse(isset($owner2->Data_File));
        ;
        $this->assertSame($check, $owner1);
        $this->assertEquals($owner1->get('id'), $check->get('id'));
    }

    public function testIssetAndEmptyLazyLoadChainedOneToOneRelation(): void
    {
        $this->connection->clear();

        $owner = Doctrine_Query::create()
            ->from('File_Owner o')
            ->where('o.name = ?', 'owner1')
            ->fetchOne();

        $this->assertFalse($owner->hasReference('Data_File'));
        $queryCount = $this->connection->count();
        $this->assertTrue(isset($owner->Data_File->filename));
        $this->assertTrue($owner->hasReference('Data_File'));
        $this->assertEquals($queryCount + 1, $this->connection->count());

        $this->assertTrue(isset($owner->Data_File->filename));
        $this->assertEquals($queryCount + 1, $this->connection->count());

        $owner->clearRelated('Data_File');

        $this->assertFalse($owner->hasReference('Data_File'));
        $queryCount = $this->connection->count();
        $this->assertFalse(empty($owner->Data_File->filename));
        $this->assertTrue($owner->hasReference('Data_File'));
        $this->assertEquals($queryCount + 1, $this->connection->count());

        $this->assertFalse(empty($owner->Data_File->filename));
        $this->assertEquals($queryCount + 1, $this->connection->count());

        $this->connection->clear();

        $owner = Doctrine_Query::create()
            ->from('File_Owner o')
            ->where('o.name = ?', 'owner2')
            ->fetchOne();

        $queryCount = $this->connection->count();
        $this->assertFalse(isset($owner->Data_File->filename));
        $this->assertEquals($queryCount + 1, $this->connection->count());
    }

    public function testIssetAndEmptyLazyLoadChainedLocalKeyRelation(): void
    {
        $this->connection->clear();

        $file = Doctrine_Query::create()
            ->from('Data_File f')
            ->where('f.filename = ?', 'file4')
            ->fetchOne();

        $this->assertFalse($file->hasReference('File_Owner'));
        $queryCount = $this->connection->count();
        $this->assertTrue(isset($file->File_Owner->name));
        $this->assertTrue($file->hasReference('File_Owner'));
        $this->assertEquals($queryCount + 1, $this->connection->count());

        $this->assertTrue(isset($file->File_Owner->name));
        $this->assertEquals($queryCount + 1, $this->connection->count());

        $file->clearRelated('File_Owner');

        $queryCount = $this->connection->count();
        $this->assertFalse(empty($file->File_Owner->name));
        $this->assertEquals($queryCount + 1, $this->connection->count());

        $this->connection->clear();

        $file = Doctrine_Query::create()
            ->from('Data_File f')
            ->where('f.filename = ?', 'file1')
            ->fetchOne();

        $queryCount = $this->connection->count();
        $this->assertFalse(isset($file->File_Owner->name));
        $this->assertEquals($queryCount, $this->connection->count());
    }

    public function testAccessOneToOneFromLocalSide(): void
    {
        $check = $this->connection->query("FROM Data_File WHERE Data_File.filename = 'file4'");
        $file1 = $this->connection->query("FROM Data_File.File_Owner WHERE Data_File.filename = 'file4'");
        $file2 = $this->connection->query("FROM Data_File.File_Owner WHERE Data_File.filename = 'file1'");
        $this->assertTrue(count($check) == 1);
        $this->assertTrue(count($file1) == 1);
        $this->assertTrue(count($file2) == 1);

        $check = $check[0];
        $file1 = $file1[0];
        $file2 = $file2[0];

        $check2 = $this->connection->query('FROM Data_File WHERE Data_File.id = ' . $file1->get('id'));
        $this->assertCount(1, $check2);
        $check2 = $check2[0];
        $this->assertEquals('file4', $check2->get('filename'));

        $this->assertTrue(isset($file1->File_Owner));
        $this->assertFalse(isset($file2->File_Owner));
        $this->assertSame($check, $file1);
        $this->assertEquals($file1->get('id'), $check->get('id'));
    }

    public function testMultipleLeftJoinBranches(): void
    {
        $query  = 'FROM MyUserOtherThing';
        $other  = $this->connection->query($query);
        $check1 = array();
        foreach ($other as $oth) {
            if (! isset($check1[$oth->other_thing_id])) {
                $check1[$oth->other_thing_id] = array();
            }
            $check1[$oth->other_thing_id][$oth->id] = $oth;
        }
        $query  = 'FROM MyUserOneThing';
        $ones   = $this->connection->query($query);
        $check2 = array();
        foreach ($ones as $one) {
            if (! isset($check2[$one->one_thing_id])) {
                $check2[$one->one_thing_id] = array();
            }
            $check2[$one->one_thing_id][$one->id] = $one;
        }

        $query = 'FROM MyUser a1,
            a1.MyOneThing a2,
            a2.MyUserOneThing a3,
            a1.MyOtherThing a4,
            a4.MyUserOtherThing a5';
        $users = $this->connection->query($query);
        foreach ($users as $u) {
            $this->assertEquals(6, $u->MyOtherThing->count(), 'incorrect count of MyOtherThing');
            foreach ($u->MyOtherThing as $o) {
                $in_check                = array_key_exists($o->id, $check1);
                $wanted_user_thing_count = $in_check ? count($check1[$o->id]) : 0;
                $this->assertEquals($wanted_user_thing_count, $o->MyUserOtherThing->count(), 'incorrect count of MyUserOtherThing on MyOtherThing');
                foreach ($o->MyUserOtherThing as $uo) {
                    $this->assertEquals($uo->other_thing_id, $o->id, 'incorrectly assigned MyOtherThing.id on MyUserOtherThing');
                    if ($in_check) {
                        $wanted_user_thing_exists = array_key_exists($uo->id, $check1[$o->id]);
                        $this->assertTrue($wanted_user_thing_exists, 'MyUserOtherThing incorrectly assigned to MyOtherThing.');
                        if ($wanted_user_thing_exists) {
                            $this->assertEquals($uo->other_thing_id, $check1[$o->id][$uo->id]->user_id, 'incorrect value of MyUserOtherThing.user_id');
                            $this->assertEquals($uo->other_thing_id, $check1[$o->id][$uo->id]->other_thing_id, 'incorrect value of MyUserOtherThing.other_thing_id');
                        }
                    }
                }
            }
        }

        $query = 'FROM MyUser a1,
            a1.MyOtherThing a2,
            a2.MyUserOtherThing a3,
            a1.MyOneThing a4,
            a4.MyUserOneThing a5';
        $users = $this->connection->query($query);
        foreach ($users as $u) {
            $this->assertEquals(6, $u->MyOneThing->count(), 'incorrect count of MyOneThing');
            foreach ($u->MyOneThing as $o) {
                $in_check                = array_key_exists($o->id, $check2);
                $wanted_user_thing_count = $in_check ? count($check2[$o->id]) : 0;
                $this->assertEquals($wanted_user_thing_count, $o->MyUserOneThing->count(), 'incorrect count of MyUserOneThing on MyOneThing');
                foreach ($o->MyUserOneThing as $uo) {
                    $this->assertEquals($uo->one_thing_id, $o->id, 'incorrectly assigned MyOneThing.id on MyUserOneThing');
                    if ($in_check) {
                        $wanted_user_thing_exists = array_key_exists($uo->id, $check2[$o->id]);
                        $this->assertTrue($wanted_user_thing_exists, 'MyUserOneThing incorrectly assigned to MyOneThing.');
                        if ($wanted_user_thing_exists) {
                            $this->assertEquals($uo->one_thing_id, $check2[$o->id][$uo->id]->user_id, 'incorrect value of MyUserOneThing.user_id');
                            $this->assertEquals($uo->one_thing_id, $check2[$o->id][$uo->id]->one_thing_id, 'incorrect value of MyUserOneThing.one_thing_id');
                        }
                    }
                }
            }
        }
    }
}
