<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('core')]
final class Doctrine_Hydrate_GraphTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';

    private function statement(array ...$rows): PDOStatement
    {
        $stmt = $this->createStub(PDOStatement::class);
        $stmt->method('fetch')->willReturn(...array(...array_values($rows), false));

        return $stmt;
    }

    public static function rightTrimModes(): iterable
    {
        yield 'disabled' => array(Doctrine_Core::PORTABILITY_NONE, ' Ada   ');
        yield 'enabled' => array(Doctrine_Core::PORTABILITY_RTRIM, ' Ada');
    }

    #[DataProvider('rightTrimModes')]
    public function testPortableRightTrimPreservesLeadingSpacesAndNonStrings(int $mode, string $expectedName): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, $mode);
        $driver = new Doctrine_Hydrator_ArrayDriver(
            array('u' => array('table' => $this->conn->getTable('User'))),
            array('u' => 'u'),
            Doctrine_Core::HYDRATE_ARRAY
        );
        $stmt = $this->statement(array('u__id' => 1, 'u__name' => ' Ada   ', 'u__loginname' => null));

        self::assertSame(array(array('id' => 1, 'name' => $expectedName, 'loginname' => null)), $driver->hydrateResultSet($stmt));
    }

    public function testPortableRightTrimPreservesBlobBytesAlongsideText(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_RTRIM);
        $driver = new Doctrine_Hydrator_ArrayDriver(
            array('s' => array('table' => $this->conn->getTable('SerializeTest'))),
            array('s' => 's'),
            Doctrine_Core::HYDRATE_ARRAY
        );
        $stmt = $this->statement(
            array('s__id' => 1, 's__clobtest' => ' first  ', 's__blobtest' => "bytes \t\0"),
            array('s__id' => 2, 's__clobtest' => 'second ', 's__blobtest' => "more\0 "),
        );

        self::assertSame(array(
            array('id' => 1, 'clobtest' => ' first', 'blobtest' => "bytes \t\0"),
            array('id' => 2, 'clobtest' => 'second', 'blobtest' => "more\0 "),
        ), $driver->hydrateResultSet($stmt));
    }

    public function testPortableRightTrimPreservesGzipChecksum(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_RTRIM);
        $driver = new Doctrine_Hydrator_RecordDriver(
            array('g' => array('table' => $this->conn->getTable('GzipTest'))),
            array('g' => 'g'),
            Doctrine_Core::HYDRATE_RECORD
        );
        // The compressed checksum ends in 0x20, a space byte.
        $stmt = $this->statement(array('g__id' => 1, 'g__gzip' => gzcompress('payload5')));

        self::assertSame('payload5', $driver->hydrateResultSet($stmt)[0]->gzip);
    }

    public function testEmptyUpdateResultRetainsTheRootIndex(): void
    {
        $driver = new Doctrine_Hydrator_RecordDriver(array(
            'u' => array('table' => $this->conn->getTable('User'), 'map' => 'name'),
        ), array('u' => 'u'), Doctrine_Core::HYDRATE_RECORD);

        $users = $driver->hydrateResultSet(0);

        self::assertCount(0, $users);
        self::assertSame('name', $users->getKeyColumn());
    }

    public function testIndexedJoinGroupsRepeatedRowsAndClosesTheCursor(): void
    {
        $users      = $this->conn->getTable('User');
        $components = array(
            'u' => array('table' => $users, 'map' => 'name', 'agg' => array('rowNumber')),
            'p' => array(
                'table'    => $this->conn->getTable('Phonenumber'),
                'parent'   => 'u',
                'relation' => $users->getRelation('Phonenumber'),
                'map'      => 'phonenumber',
            ),
        );
        // The first component is the root even if the caller has iterated over the map.
        next($components);
        $driver = new Doctrine_Hydrator_RecordDriver($components, array('u' => 'u', 'p' => 'p'), Doctrine_Core::HYDRATE_RECORD);
        $first  = array('u__id' => 1, 'u__name' => 'Ada', 'p__id' => 7, 'p__phonenumber' => '0123');
        $second = array('u__id' => 1, 'u__name' => 'Ada', 'p__id' => 8, 'p__phonenumber' => '0456');
        $stmt   = $this->createMock(PDOStatement::class);
        // A computed row number changes on every row but is not part of the user's identity.
        $stmt->method('fetch')->willReturn($first + array('u__0' => 1), $second + array('u__0' => 2), $first + array('u__0' => 3), false);
        $stmt->expects(self::once())->method('closeCursor');

        $result = $driver->hydrateResultSet($stmt);

        self::assertSame(array('Ada'), $result->getKeys());
        $phones = $result['Ada']->Phonenumber;
        self::assertSame('phonenumber', $phones->getKeyColumn());
        self::assertSame(array('0123', '0456'), $phones->getKeys());
        self::assertSame(8, $phones['0456']->id);
        self::assertSame($phones->getData(), $phones->getSnapshot());
    }

    public static function contactRelations(): iterable
    {
        yield 'to one' => array(Doctrine_Relation::ONE);
        yield 'to many' => array(Doctrine_Relation::MANY);
    }

    #[DataProvider('contactRelations')]
    public function testJoinedRecordsAndListenersReceiveTheirOwnHydrationEvents(int $type): void
    {
        $users    = $this->conn->getTable('User');
        $contacts = $this->conn->getTable('HydrationContact');
        $users->bind(array('HydrationContact as Contact', array('local' => 'id', 'foreign' => 'user_id')), $type);
        $listener = new class extends Doctrine_Record_Listener {
            public array $events = array();

            public function preHydrate(Doctrine_Event $event): void
            {
                $this->events[] = array('pre', $event->getInvoker(), $event->data);
            }

            public function postHydrate(Doctrine_Event $event): void
            {
                $this->events[] = array('post', $event->getInvoker(), $event->data);
            }
        };
        $users->addRecordListener($listener);
        $contacts->addRecordListener($listener);
        $driver = new Doctrine_Hydrator_RecordDriver(array(
            'u' => array('table' => $users),
            'c' => array('table' => $contacts, 'parent' => 'u', 'relation' => $users->getRelation('Contact')),
        ), array('u' => 'u', 'c' => 'c'), Doctrine_Core::HYDRATE_RECORD);

        $result = $driver->hydrateResultSet($this->statement(array('u__id' => 1, 'c__id' => 9, 'c__label' => 'home')));

        $user    = $result[0];
        $contact = $type === Doctrine_Relation::ONE ? $user->Contact : $user->Contact[0];
        self::assertSame(array(
            array('pre', $users, array('id' => 1)),
            array('post', $users, $user),
            array('pre', $contacts, array('id' => 9, 'label' => 'home')),
            array('post', $contacts, $contact),
        ), $listener->events);
        self::assertSame('HOME', $contact->label);
        self::assertTrue($contact->hydrated);
    }

    public function testUnrelatedComponentErrorIdentifiesBothModelAndAlias(): void
    {
        $driver = new Doctrine_Hydrator_ArrayDriver(array(
            'u' => array('table' => $this->conn->getTable('User')),
            'p' => array('table' => $this->conn->getTable('Phonenumber')),
        ), array('u' => 'u', 'p' => 'p'), Doctrine_Core::HYDRATE_ARRAY);

        $this->expectException(Doctrine_Hydrator_Exception::class);
        $this->expectExceptionMessage(
            '"Phonenumber" with an alias of "p" in your query does not reference the parent component it is related to.'
        );
        $driver->hydrateResultSet($this->statement(array('u__id' => 1, 'p__id' => 2)));
    }

    public function testMissingParentSkipsOnlyItsOwnBranch(): void
    {
        $users  = $this->conn->getTable('User');
        $phones = $this->conn->getTable('Phonenumber');
        $driver = new Doctrine_Hydrator_ArrayDriver(array(
            'u' => array('table' => $users),
            'p' => array('table' => $phones, 'parent' => 'u', 'relation' => $users->getRelation('Phonenumber')),
            'g' => array('table' => $this->conn->getTable('Group'), 'parent' => 'p', 'relation' => $phones->getRelation('Group')),
            'e' => array('table' => $this->conn->getTable('Email'), 'parent' => 'u', 'relation' => $users->getRelation('Email')),
        ), array('u' => 'u', 'p' => 'p', 'g' => 'g', 'e' => 'e'), Doctrine_Core::HYDRATE_ARRAY);

        $result = $driver->hydrateResultSet($this->statement(array(
            'u__id' => 1, 'p__id' => null, 'g__id' => null, 'e__id' => 3,
        )));

        self::assertSame(array(array('id' => 1, 'Phonenumber' => array(), 'Email' => array('id' => 3))), $result);
    }

    public function testCompositeIdentifiersKeepEachPartDistinct(): void
    {
        $links = $this->conn->getTable('CPK_Association');
        $links->hasOne('CPK_Test as Owner', array('local' => 'test1_id', 'foreign' => 'id'));
        $driver = new Doctrine_Hydrator_ArrayDriver(array(
            'a' => array('table' => $links),
            'o' => array('table' => $this->conn->getTable('CPK_Test'), 'parent' => 'a', 'relation' => $links->getRelation('Owner')),
        ), array('a' => 'a', 'o' => 'o'), Doctrine_Core::HYDRATE_ARRAY);

        $result = $driver->hydrateResultSet($this->statement(
            array('a__test1_id' => 1, 'a__test2_id' => 23, 'o__id' => 1),
            array('a__test1_id' => 12, 'a__test2_id' => 3, 'o__id' => 12),
            array('a__test1_id' => 4, 'a__test2_id' => 3, 'o__id' => 4),
        ));

        self::assertSame(array(array('id' => 1), array('id' => 12), array('id' => 4)), array_column($result, 'Owner'));
    }
}

class HydrationContact extends Doctrine_Record
{
    public bool $hydrated = false;

    public function setTableDefinition(): void
    {
        $this->hasColumn('user_id', 'integer');
        $this->hasColumn('label', 'string', 30);
    }

    public function preHydrate($event): void
    {
        $data          = $event->data;
        $data['label'] = strtoupper($data['label']);
        $event->data   = $data;
    }

    public function postHydrate($event): void
    {
        $event->data->hydrated = true;
    }
}
