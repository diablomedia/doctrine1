<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class RelationPropertyTest extends WritePropertyTestBase
{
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

    private function user(int $id): User
    {
        $user = $this->objTable->find($id);
        self::assertInstanceOf(User::class, $user);
        return $user;
    }

    public function testRefreshRestoresScalarsAndReloadsMembershipOnlyWhenDeep(): void
    {
        $this->forAll(Generators::elements(self::USERS), Generators::bool(), Generators::bool(), DoctrineGenerators::paddedInteger())
            ->then($this->isolated(function (int $owner, bool $deep, bool $overwrite, string $name): void {
                $this->objTable->setAttribute(Doctrine_Core::ATTR_HYDRATE_OVERWRITE, $overwrite);
                $user = $this->user($owner);
                $other = $this->user(4 - $owner);
                $other->name = 'pending';
                $user->name = 'discard';
                $before = $user->Phonenumber->getPrimaryKeys();
                sort($before);
                $moved = $before[0];
                $this->conn->exec('UPDATE phonenumber SET entity_id = ? WHERE id = ?', [$other->id, $moved]);
                $this->conn->exec('UPDATE entity SET name = ? WHERE id = ?', [$name, $owner]);

                self::assertSame($user, $user->refresh($deep));
                self::assertSame($name, $user->name);
                self::assertSame([], $user->getModified());
                self::assertSame(Doctrine_Record::STATE_CLEAN, $user->state());
                self::assertSame($overwrite, $this->objTable->getAttribute(Doctrine_Core::ATTR_HYDRATE_OVERWRITE));
                self::assertEqualsCanonicalizing($deep ? array_slice($before, 1) : $before, $user->Phonenumber->getPrimaryKeys());
                self::assertSame(['name' => 'pending'], $other->getModified());
            }));
    }

    public function testTargetedRefreshLeavesOtherLoadedRelationshipsAndLocalEditsAlone(): void
    {
        $this->forAll(Generators::elements(self::USERS), Generators::elements(self::GROUPS), Generators::bool())
            ->then($this->isolated(function (int $owner, int $group, bool $phonesFirst): void {
                $user = $this->user($owner);
                $user->name = 'pending';
                $phones = $user->Phonenumber->getPrimaryKeys();
                self::assertSame([], $user->Group->getPrimaryKeys());
                $this->conn->exec('DELETE FROM phonenumber WHERE entity_id = ?', [$owner]);
                $this->conn->exec('INSERT INTO groupuser (user_id, group_id) VALUES (?, ?)', [$owner, $group]);

                $user->refreshRelated($phonesFirst ? 'Phonenumber' : 'Group');
                self::assertSame($phonesFirst ? [] : $phones, $user->Phonenumber->getPrimaryKeys());
                self::assertSame($phonesFirst ? [] : [$group], $user->Group->getPrimaryKeys());
                $user->refreshRelated($phonesFirst ? 'Group' : 'Phonenumber');
                self::assertSame([], $user->Phonenumber->getPrimaryKeys());
                self::assertSame([$group], $user->Group->getPrimaryKeys());
                self::assertSame(['name' => 'pending'], $user->getModified());
            }));
    }

    public function testRefreshingAnEmailReferenceFollowsTheCurrentForeignKey(): void
    {
        $this->forAll(Generators::elements(self::USERS), Generators::bool())
            ->then($this->isolated(function (int $id, bool $reverse): void {
                foreach ([11, 12] as $key) {
                    $this->conn->insert($this->conn->getTable(Email::class), ['id' => $key, 'address' => "$key@example.org"]);
                }
                $user = $this->user($id);
                foreach ($reverse ? [12, null, 11] : [11, 12, null] as $key) {
                    $user->email_id = $key;
                    $user->refreshRelated('Email');
                    self::assertSame($key !== null, $user->hasReference('Email'));
                    if ($key !== null) {
                        self::assertSame($key, $user->Email->id);
                        self::assertSame("$key@example.org", $user->Email->address);
                    }
                }
            }));
    }

    public function testFromArrayPreservesOmittedPhonesAndHonorsShallowUpdates(): void
    {
        $this->forAll(Generators::elements(self::USERS), Generators::bool(), Generators::bool(), DoctrineGenerators::paddedInteger())
            ->then($this->isolated(function (int $owner, bool $deep, bool $includePhone, string $number): void {
                $user = $this->user($owner);
                $collection = $user->Phonenumber;
                $phones = $collection->getPrimaryKeys();
                $data = ['name' => "Edited $number"];
                $expected = [2 => '002', 4 => '004', 6 => '006'];
                if ($includePhone) {
                    $data['Phonenumber'] = [['phonenumber' => $number]];
                    if ($deep) {
                        $expected[$phones[0]] = $number;
                    }
                }
                $user->fromArray($data, $deep);
                self::assertSame($collection, $user->Phonenumber);
                $user->save();
                $this->conn->clear();
                self::assertSame($data['name'], $this->user($owner)->name);
                self::assertSame(self::PHONES, $this->phoneOwners());
                $rows = $this->conn->fetchAll('SELECT id, phonenumber FROM phonenumber ORDER BY id');
                self::assertSame($expected, array_column($rows, 'phonenumber', 'id'));
            }));
    }

    public function testExplicitIdentifiersRefreshFieldsAndProcessFollowingRelations(): void
    {
        $this->forAll(Generators::elements(self::USERS), Generators::bool(), Generators::elements(self::GROUPS))
            ->then($this->isolated(function (int $id, bool $named, int $group): void {
                $data = ['_identifier' => $named ? ['id' => $id] : $id, 'name' => 'unsaved', 'Group' => [$group]];
                foreach (['fromArray', 'synchronizeWithArray'] as $method) {
                    $user = new User();
                    $user->$method($data);
                    self::assertSame(['id' => $id], $user->identifier());
                    self::assertSame("User $id", $user->name);
                    self::assertSame(Doctrine_Record::STATE_CLEAN, $user->state());
                    self::assertSame([], $user->getModified());
                    self::assertSame([$group], $user->Group->getPrimaryKeys());
                    $this->assertMemberships([], $method);
                }
            }));
    }

    public function testFromArrayReplacesGroupIdsAndSynchronizationRemovesOmittedLinks(): void
    {
        $this->forAll(Generators::elements(self::GROUPS), Generators::seq(Generators::elements(self::GROUPS)), DoctrineGenerators::paddedInteger())
            ->withMaxSize(8)->then($this->isolated(function (int $first, array $rest, string $name): void {
                $user = $this->user(1);
                $user->link('Group', [5, 7], true);
                $this->user(3)->link('Group', [7, 9], true);
                $groups = [$first, ...$rest];
                $user->fromArray(['Group' => $groups]);
                $user->save();
                $expected = [1 => array_fill_keys($groups, true), 3 => [7 => true, 9 => true]];
                $this->assertMemberships($expected, $name);
                $user->synchronizeWithArray(['name' => $name, 'unmapped_field' => 'ignored']);
                $user->save();
                $this->conn->clear();
                self::assertSame($name, $this->user(1)->name);
                self::assertSame('User 3', $this->user(3)->name);
                $this->assertMemberships([3 => [7 => true, 9 => true]], $name);
                self::assertSame(self::GROUPS, $this->conn->fetchColumn('SELECT id FROM entity WHERE type = 1 ORDER BY id'));
            }));
    }

    public function testSynchronizingPhoneEditsTwiceKeepsTheSameRows(): void
    {
        $this->forAll(Generators::elements(self::USERS), Generators::bool(), Generators::bool(), DoctrineGenerators::paddedInteger())
            ->then($this->isolated(function (int $owner, bool $keepFirst, bool $append, string $number): void {
                $user = $this->user($owner);
                $phones = $user->Phonenumber->getPrimaryKeys();
                $expected = array_filter(self::PHONES, static fn(int $id): bool => $id !== $owner);
                $data = [];
                if ($keepFirst) {
                    $data['Phonenumber'][0] = ['phonenumber' => $number];
                    $expected[$phones[0]] = $owner;
                }
                if ($append) {
                    // Leave gaps so the new entry cannot overwrite an existing child.
                    $data['Phonenumber'][3] = ['phonenumber' => "9$number"];
                }
                $user->synchronizeWithArray($data);
                $user->save();
                if ($append) {
                    $expected[(int) $user->Phonenumber[3]->id] = $owner;
                }
                ksort($expected);
                self::assertSame($expected, $this->phoneOwners());
                $sql = 'SELECT id, phonenumber FROM phonenumber WHERE entity_id = ? ORDER BY id';
                $stored = $this->conn->fetchAll($sql, [$owner]);
                $numbers = [...($keepFirst ? [$number] : []), ...($append ? ["9$number"] : [])];
                self::assertSame($numbers, array_column($stored, 'phonenumber'));

                $user->synchronizeWithArray($data);
                $user->save();
                self::assertSame($stored, $this->conn->fetchAll($sql, [$owner]));
                self::assertSame($expected, $this->phoneOwners());
            }));
    }

    public function testSynchronizingGroupIdsReplacesOnlyTheSelectedMemberships(): void
    {
        $this->forAll(Generators::seq(Generators::elements(self::GROUPS)))->withMaxSize(10)
            ->then($this->isolated(function (array $groups): void {
                $user = $this->user(1);
                $user->link('Group', [5, 7], true);
                $this->user(3)->link('Group', [7, 9], true);
                $expected = [1 => array_fill_keys($groups, true), 3 => [7 => true, 9 => true]];
                foreach ([$groups, array_reverse($groups)] as $order) {
                    $user->synchronizeWithArray(['Group' => $order]);
                    $user->save();
                    $this->assertMemberships($expected, json_encode($order, JSON_THROW_ON_ERROR));
                }
                self::assertSame(self::GROUPS, $this->conn->fetchColumn('SELECT id FROM entity WHERE type = 1 ORDER BY id'));
            }));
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
