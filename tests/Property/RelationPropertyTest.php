<?php

declare(strict_types=1);

use Eris\Generators;
use Eris\TestTrait;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class RelationPropertyTest extends Doctrine_UnitTestCase
{
    use TestTrait;

    private const USERS = [1, 3];
    private const GROUPS = [5, 7, 9];
    private const PHONES = [2 => 1, 4 => 1, 6 => 3];

    public function prepareData(): void
    {
        $entity = $this->conn->getTable(Entity::class);
        foreach (self::USERS as $id) {
            $this->conn->insert($entity, ['id' => $id, 'type' => 0, 'name' => "User $id"]);
        }
        foreach (self::GROUPS as $id) {
            $this->conn->insert($entity, ['id' => $id, 'type' => 1, 'name' => "Group $id"]);
        }
        foreach (self::PHONES as $id => $owner) {
            $this->conn->insert($this->conn->getTable(Phonenumber::class), ['id' => $id, 'entity_id' => $owner, 'phonenumber' => "00$id"]);
        }
    }

    // Roll back each example, including the smaller examples Eris retries on failure.
    private function isolated(callable $check): Closure
    {
        return function (...$args) use ($check): void {
            $this->conn->beginTransaction();
            try {
                $check(...$args);
            } finally {
                $this->conn->rollback();
                $this->conn->clear();
            }
        };
    }

    private function user(int $id): User
    {
        $user = $this->objTable->find($id);
        self::assertInstanceOf(User::class, $user);
        return $user;
    }

    public function testSavingTheParentPersistsEmailAndPhonesWithoutDuplicatingThem(): void
    {
        $numbers = Generators::seq(Generators::elements('0', '00', '001', '123', '555'));
        $this->forAll(DoctrineGenerators::paddedInteger(), $numbers)->withMaxSize(8)
            ->then($this->isolated(function (string $name, array $phones): void {
                $user = new User();
                $user->name = $name;
                $user->Email->address = "$name@example.com";
                foreach ($phones as $number) {
                    $phone = new Phonenumber();
                    $phone->phonenumber = $number;
                    $user->Phonenumber->add($phone);
                }
                $user->save();
                $id = (int) $user->id;
                $emailId = (int) $user->Email->id;
                $phoneIds = array_map('intval', $user->Phonenumber->getPrimaryKeys());
                self::assertCount(count($phones), array_unique($phoneIds));
                $this->conn->clear();

                $loaded = $this->user($id);
                self::assertSame($name, $loaded->name);
                self::assertSame($emailId, $loaded->email_id);
                self::assertSame("$name@example.com", $loaded->Email->address);
                $stored = $this->conn->fetchAll('SELECT id, phonenumber FROM phonenumber WHERE entity_id = ? ORDER BY id', [$id]);
                self::assertSame($phoneIds, array_column($stored, 'id'));
                self::assertSame($phones, array_column($stored, 'phonenumber'));

                $loaded->Email->address = "updated$name@example.com";
                foreach ($loaded->Phonenumber as $phone) {
                    $phone->phonenumber = '9' . $phone->phonenumber;
                }
                $loaded->save();
                $loaded->save();
                self::assertSame(
                    [['id' => $emailId, 'address' => "updated$name@example.com"]],
                    $this->conn->fetchAll('SELECT id, address FROM email'),
                );
                $updated = $this->conn->fetchAll('SELECT id, phonenumber FROM phonenumber WHERE entity_id = ? ORDER BY id', [$id]);
                self::assertSame($phoneIds, array_column($updated, 'id'));
                self::assertSame(array_map(static fn(string $number): string => '9' . $number, $phones), array_column($updated, 'phonenumber'));
            }));
    }

    public function testRemovingChildrenFromALoadedCollectionDeletesOnlyThoseRows(): void
    {
        $phones = Generators::seq(Generators::elements(array_keys(self::PHONES)));
        $this->forAll(Generators::elements(self::USERS), $phones, DoctrineGenerators::paddedInteger())
            ->withMaxSize(6)->then($this->isolated(function (int $owner, array $removed, string $number): void {
                $user = $this->user($owner);
                $expected = self::PHONES;
                foreach ($user->Phonenumber->getData() as $key => $phone) {
                    if (in_array($phone->id, $removed, true)) {
                        $user->Phonenumber->remove($key);
                        unset($expected[$phone->id]);
                    }
                }
                $new = new Phonenumber();
                $new->phonenumber = $number;
                $user->Phonenumber->add($new);
                $user->save();
                $expected[(int) $new->id] = $owner;
                self::assertSame($expected, $this->phoneOwners());
                self::assertSame($number, $this->conn->fetchOne('SELECT phonenumber FROM phonenumber WHERE id = ?', [$new->id]));
            }));
    }

    private function phoneOwners(): array
    {
        return array_column($this->conn->fetchAll('SELECT id, entity_id FROM phonenumber ORDER BY id'), 'entity_id', 'id');
    }

    public function testLinkingAndUnlinkingPhonesChangesOnlyTheSelectedOwner(): void
    {
        $operations = DoctrineGenerators::operations(['link', 'unlink', 'linkNow', 'unlinkNow'], self::USERS, array_keys(self::PHONES));
        $this->forAll($operations)->withMaxSize(16)->then($this->isolated(function (array $steps): void {
            $expected = self::PHONES;
            $history = json_encode($steps, JSON_THROW_ON_ERROR);
            foreach ($steps as $step => [$action, $owner, $phone]) {
                // Immediate SQL operations bypass any previously loaded collections.
                $this->conn->clear();
                $user = $this->user($owner);
                $now = str_ends_with($action, 'Now');
                $context = "Step $step in $history";
                $before = $expected;
                if ($action === 'link' || $action === 'linkNow') {
                    $user->link('Phonenumber', [$phone], $now);
                    $expected[$phone] = $owner;
                } else {
                    $user->unlink('Phonenumber', [$phone], $now);
                    if ($expected[$phone] === $owner) {
                        $expected[$phone] = null;
                    }
                }
                if (!$now) {
                    self::assertSame($before, $this->phoneOwners(), $context);
                    $user->save();
                }
                self::assertSame($expected, $this->phoneOwners(), $context);
            }
        }));
    }

    public function testDeferredGroupEditsPersistOnlyWhenTheirOwnerIsSaved(): void
    {
        $operations = DoctrineGenerators::operations(['link', 'unlink', 'unlinkAll', 'save'], self::USERS, self::GROUPS);
        $this->forAll($operations)->withMaxSize(20)->then($this->isolated(function (array $steps): void {
            $users = [];
            $saved = [];
            foreach (self::USERS as $owner) {
                $users[$owner] = $this->user($owner);
                $users[$owner]->link('Group', [5, 7], true);
                $saved[$owner] = [5 => true, 7 => true];
            }
            $pending = $saved;
            $history = json_encode($steps, JSON_THROW_ON_ERROR);
            foreach ($steps as $step => [$action, $owner, $group]) {
                $context = "Step $step in $history";
                $user = $users[$owner];
                if ($action === 'link') {
                    $user->link('Group', [$group]);
                    $pending[$owner][$group] = true;
                } elseif ($action === 'unlink') {
                    $user->unlink('Group', [$group]);
                    unset($pending[$owner][$group]);
                } elseif ($action === 'unlinkAll') {
                    $user->unlink('Group');
                    $pending[$owner] = [];
                } else {
                    $user->save();
                    $saved[$owner] = $pending[$owner];
                }
                self::assertEqualsCanonicalizing(array_keys($pending[$owner]), $user->Group->getPrimaryKeys(), $context);
                $this->assertMemberships($saved, $context);
            }

            foreach ($users as $owner => $user) {
                $user->save();
                $saved[$owner] = $pending[$owner];
                $this->assertMemberships($saved, $history);
            }
            self::assertSame(self::GROUPS, $this->conn->fetchColumn('SELECT id FROM entity WHERE type = 1 ORDER BY id'));
        }));
    }

    public function testRemovingASharedGroupFromOneCollectionPreservesTheOtherLink(): void
    {
        $this->forAll(Generators::elements(self::USERS), DoctrineGenerators::paddedInteger(), Generators::bool())
            ->then($this->isolated(function (int $removed, string $name, bool $reverse): void {
                $group = new Group();
                $group->name = $name;
                $users = [];
                foreach ($reverse ? array_reverse(self::USERS) : self::USERS as $id) {
                    $users[$id] = $this->user($id);
                    $users[$id]->Group->add($group);
                }
                foreach ($users as $user) {
                    $user->save();
                }
                $groupId = (int) $group->id;
                $memberships = array_fill_keys(self::USERS, [$groupId => true]);
                $this->assertMemberships($memberships, $name);

                $users[$removed]->Group->remove(0);
                $users[$removed]->save();
                $memberships[$removed] = [];
                $this->assertMemberships($memberships, $name);
                $this->conn->clear();
                $reloaded = $this->conn->getTable(Group::class)->find($groupId);
                self::assertInstanceOf(Group::class, $reloaded);
                self::assertSame($name, $reloaded->name);
                $members = $reloaded->get('User');
                self::assertInstanceOf(Doctrine_Collection::class, $members);
                self::assertSame(array_values(array_diff(self::USERS, [$removed])), $members->getPrimaryKeys());
            }));
    }

    public function testFailedGroupInsertRollsBackTheWholeCascade(): void
    {
        // Let Doctrine own the outermost transaction so the test can detect a partial commit.
        $this->forAll(DoctrineGenerators::paddedInteger(), Generators::choose(1, 4), Generators::choose(0, 3))
            ->then(function (string $login, int $phones, int $beforeFailure): void {
                $this->conn->clear();
                $user = new User();
                $user->loginname = $login;
                $user->Email->address = "$login@example.com";
                for ($i = 0; $i < $phones; ++$i) {
                    $user->Phonenumber[$i]->phonenumber = "$login-$i";
                }
                for ($i = 0; $i < $beforeFailure; ++$i) {
                    $user->Group[$i]->loginname = "group-$i";
                }
                // Groups and users share the unique loginname column in entity.
                $user->Group[$beforeFailure]->loginname = $login;
                try {
                    $user->save();
                    self::fail('Saving a group with the same login as its user should fail.');
                } catch (Doctrine_Connection_Exception $error) {
                    self::assertSame(23000, $error->getCode(), $error->getMessage());
                }
                self::assertSame(0, $this->conn->getTransactionLevel());
                self::assertSame([...self::USERS, ...self::GROUPS], $this->conn->fetchColumn('SELECT id FROM entity ORDER BY id'));
                self::assertSame(self::PHONES, $this->phoneOwners());
                self::assertSame([], $this->conn->fetchColumn('SELECT id FROM email'));
                self::assertSame([], $this->conn->fetchColumn('SELECT id FROM groupuser'));
            });
    }

    private function assertMemberships(array $memberships, string $context): void
    {
        $expected = [];
        foreach ($memberships as $owner => $groups) {
            ksort($groups);
            foreach (array_keys($groups) as $group) {
                $expected[] = ['user_id' => $owner, 'group_id' => $group];
            }
        }
        $stored = $this->conn->fetchAll('SELECT user_id, group_id FROM groupuser ORDER BY user_id, group_id');
        self::assertSame($expected, $stored, $context);
    }
}
