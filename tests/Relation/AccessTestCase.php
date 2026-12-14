<?php
#[\PHPUnit\Framework\Attributes\Group('relation')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Relation_AccessTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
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

        $this->connection->flush();
        $this->connection->clear();
    }

    public function prepareTables(): void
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

        $check = $check[0];
        self::assertInstanceOf(File_Owner::class, $check);
        $owner1 = $owner1[0];
        self::assertInstanceOf(File_Owner::class, $owner1);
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
        self::assertInstanceOf(File_Owner::class, $owner);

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
        self::assertInstanceOf(Data_File::class, $file);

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
        self::assertInstanceOf(Data_File::class, $check);
        $file1 = $file1[0];
        self::assertInstanceOf(Data_File::class, $file1);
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
        $user       = new MyUser();
        $user->name = 'user1';
        for ($i = 0; $i < 6; ++$i) {
            $user->MyOneThing[$i]->name   = 'one' . $i;
            $user->MyOtherThing[$i]->name = 'other' . $i;
        }
        $user->save();

        // Each branch has both matched and unmatched rows in the same result.
        foreach (array(0, 1, 2, 4, 5) as $index) {
            $user->MyOneThing[$index]->MyUserOneThing[0]->user_id = $user->id;
        }
        foreach (array(3, 4) as $index) {
            $user->MyOtherThing[$index]->MyUserOtherThing[0]->user_id = $user->id;
        }
        $user->save();

        foreach (array(
            'FROM MyUser u, u.MyOneThing a, a.MyUserOneThing b, u.MyOtherThing c, c.MyUserOtherThing d',
            'FROM MyUser u, u.MyOtherThing c, c.MyUserOtherThing d, u.MyOneThing a, a.MyUserOneThing b',
        ) as $dql) {
            $this->conn->clear();
            $users = $this->conn->query($dql);
            $this->assertCount(1, $users);
            $loaded     = $users[0];
            $queryCount = $this->conn->count();

            $this->assertCount(6, $loaded->MyOneThing);
            $this->assertCount(6, $loaded->MyOtherThing);
            $one = array();
            foreach ($loaded->MyOneThing as $thing) {
                foreach ($thing->MyUserOneThing as $link) {
                    $this->assertSame($thing->id, $link->one_thing_id);
                    $this->assertSame($loaded->id, $link->user_id);
                    $one[] = $thing->name;
                }
            }
            $this->assertEqualsCanonicalizing(array('one0', 'one1', 'one2', 'one4', 'one5'), $one);

            $other = array();
            foreach ($loaded->MyOtherThing as $thing) {
                foreach ($thing->MyUserOtherThing as $link) {
                    $this->assertSame($thing->id, $link->other_thing_id);
                    $this->assertSame($loaded->id, $link->user_id);
                    $other[] = $thing->name;
                }
            }
            $this->assertEqualsCanonicalizing(array('other3', 'other4'), $other);
            $this->assertSame($queryCount, $this->conn->count());
        }
    }
}
