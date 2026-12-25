<?php

declare(strict_types=1);

#[\PHPUnit\Framework\Attributes\Group('database')]
final class Doctrine_Connection_PersistenceGraphTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Entity', 'Email', 'Phonenumber', 'Groupuser', 'ForeignKeyTest', 'Account'];
        parent::prepareTables();
    }

    public function prepareData(): void {}

    public function testFlushOrdersReferencedRowsBeforeForeignKeys(): void
    {
        $user = $this->conn->getTable('User');
        self::assertSame([], $this->unitOfWork->buildFlushTree([]));
        self::assertSame(['User'], $this->unitOfWork->buildFlushTree([$user, 'User']));
        foreach ([
            ['Phonenumber', $user, 'Email'],
            ['Email', 'Phonenumber', $user],
            [$user, 'Email', 'Phonenumber', 'User'],
        ] as $tables) {
            self::assertSame(['Email', 'User', 'Phonenumber'], $this->unitOfWork->buildFlushTree($tables));
        }
        $order = $this->unitOfWork->buildFlushTree(['Groupuser', 'Group', $user]);
        self::assertSame('Groupuser', array_pop($order));
        self::assertEqualsCanonicalizing(['User', 'Group'], $order);
    }

    public function testSaveGraphPersistsBothSidesAndOnlyChangedMemberships(): void
    {
        $user                              = new User();
        $user->name                        = 'Ada';
        $user->Email->address              = 'ada@example.org';
        $user->Phonenumber[0]->phonenumber = '123';
        $user->Group[0]->name              = 'Original';
        $user->Group[1]->name              = 'Retained';

        self::assertTrue($this->unitOfWork->saveGraph($user));
        self::assertSame(Doctrine_Record::STATE_CLEAN, $user->state());
        self::assertSame($user->Email->id, $user->email_id);
        self::assertSame($user->id, $user->Phonenumber[0]->entity_id);
        self::assertSame('ada@example.org', $this->conn->fetchOne(
            'SELECT e.address FROM email e JOIN entity u ON u.email_id = e.id JOIN phonenumber p ON p.entity_id = u.id WHERE p.phonenumber = ?',
            ['123'],
        ));

        $memberships = 'SELECT g.name FROM entity g JOIN groupuser m ON g.id = m.group_id WHERE m.user_id = ? ORDER BY g.name';
        self::assertSame(['Original', 'Retained'], $this->conn->fetchColumn($memberships, [$user->id]));
        unset($user->Group[0]);
        $user->Group[] = $this->conn->getTable('Group')->create(['name' => 'Added']);
        $user->save();
        $user->save();

        self::assertSame(['Added', 'Retained'], $this->conn->fetchColumn($memberships, [$user->id]));
        self::assertSame(3, $this->conn->fetchOne('SELECT COUNT(*) FROM entity WHERE type = 1'));
        self::assertSame([], $user->Group->getDeleteDiff());
        self::assertSame([], $user->Group->getInsertDiff());
    }

    public static function accountUnlinkTargets(): iterable
    {
        yield 'no ID supplied' => [null, true];
        yield 'matching ID' => [0, true];
        yield 'unrelated ID' => [1, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('accountUnlinkTargets')]
    public function testDeferredOneToOneUnlinkRetainsTheLoadedReferenceUntilSave(?int $idOffset, bool $detach): void
    {
        $user = new User();
        self::assertInstanceOf(User::class, $user);
        $user->name            = 'Ada';
        $user->Account->amount = 10;
        $user->save();
        $userId    = (int) $user->id;
        $accountId = (int) $user->Account->id;
        $sql       = 'SELECT entity_id FROM account WHERE id = ?';

        if ($idOffset === null) {
            // 4.x attempts to use the whole identifier array as a pending unlink key.
            $this->expectException(TypeError::class);
            $user->unlink('Account');

            return;
        }

        $user->unlink('Account', $accountId + $idOffset);
        self::assertTrue($user->hasReference('Account'));
        self::assertSame($userId, $this->conn->fetchOne($sql, [$accountId]));
        $user->save();
        self::assertSame([], $user->getPendingUnlinks());
        self::assertSame([$detach ? null : $userId], $this->conn->fetchColumn($sql, [$accountId]));
    }

    public function testUnlinkingAnUnsavedAccountWithoutAnIdRaisesTypeError(): void
    {
        $user                  = new User();
        $user->Account->amount = 10;
        $this->expectException(TypeError::class);
        $user->unlink('Account');
    }

    public function testLockedRecordsAreSkippedWithoutWriting(): void
    {
        foreach ([Doctrine_Record::STATE_TLOCKED, Doctrine_Record::STATE_LOCKED] as $state) {
            $record          = new Email();
            $record->address = 'locked@example.org';
            $record->state($state);
            self::assertFalse($this->unitOfWork->saveGraph($record));
            self::assertSame($state, $record->state());
        }
        self::assertSame(0, $this->conn->fetchOne('SELECT COUNT(*) FROM email'));
    }

    public function testCascadeRefetchesChildrenAndLeavesUnrelatedRowsAlone(): void
    {
        $table  = $this->conn->getTable('ForeignKeyTest');
        $parent = $table->create(['name' => 'parent']);
        self::assertInstanceOf(ForeignKeyTest::class, $parent);
        $parent->Children[0]->name              = 'child';
        $parent->Children[0]->Children[0]->name = 'grandchild';
        $parent->save();
        self::assertCount(1, $parent->Children);

        // This child is absent from the collection already loaded on the parent.
        $table->create(['name' => 'late child', 'parent_id' => $parent->id])->save();
        $table->create(['name' => 'unrelated'])->save();
        self::assertSame(5, $table->count());

        $parent->delete();
        self::assertSame(Doctrine_Record::STATE_TCLEAN, $parent->state());
        self::assertSame(['unrelated'], $this->conn->fetchColumn('SELECT name FROM foreign_key_test'));
    }
}
