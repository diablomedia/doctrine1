<?php

/*
 *  $Id$
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 * A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 * OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 * LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 * DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 * THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 * (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 *
 * This software consists of voluntary contributions made by many individuals
 * and is licensed under the LGPL. For more information, see
 * <http://www.doctrine-project.org>.
 */

/**
 * Doctrine_AuditLogTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('behaviors')]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_AuditLogTestCase extends Doctrine_UnitTestCase
{
    /** @var Doctrine_Connection_Profiler */
    protected $profiler;

    public function prepareData(): void {}

    public function prepareTables(): void
    {
        $this->profiler = new Doctrine_Connection_Profiler();
        $this->conn->addListener($this->profiler);
        $this->tables = ['VersioningTest', 'VersioningTestVersion', 'VersioningTest2'];

        parent::prepareTables();
    }

    public function testListenerWritesTheVersionAliasOnInsertUpdateAndDelete(): void
    {
        $log = $this->getMockBuilder(Doctrine_AuditLog::class)
            ->setConstructorArgs([[
                'version' => ['name' => 'row_version', 'alias' => 'version'],
                'className' => 'VersioningTestVersion',
                'deleteVersions' => false,
            ]])
            ->onlyMethods(['getMaxVersion'])
            ->getMock();
        $log->method('getMaxVersion')->willReturn(1);
        $listener = new Doctrine_AuditLog_Listener($log);
        $record = new VersioningTest();
        $record->name = 'original';

        $listener->preInsert(new Doctrine_Event($record, Doctrine_Event::RECORD_INSERT));
        self::assertSame(1, $record->version);
        $record->save();

        $record->name = 'updated';
        $listener->preUpdate(new Doctrine_Event($record, Doctrine_Event::RECORD_UPDATE));
        self::assertSame(2, $record->version);

        $listener->preDelete(new Doctrine_Event($record, Doctrine_Event::RECORD_DELETE));
        self::assertNull($record->version);
    }

    public function testVersioningListenerListensAllManipulationOperations(): void
    {
        $entity = new VersioningTest();

        $entity->name = 'zYne';
        $entity->save();
        $this->assertEquals(1, $entity->version);

        $entity->name = 'zYne 2';
        $entity->save();
        $this->assertEquals('zYne 2', $entity->name);
        $this->assertEquals(2, $entity->version);
        $this->conn->clear();

        $entity = $this->conn->getTable('VersioningTest')->find(1);
        self::assertInstanceOf(VersioningTest::class, $entity);

        $this->assertEquals('zYne 2', $entity->name);
        $this->assertEquals(2, $entity->version);

        $entity->revert(1);

        $this->assertEquals('zYne', $entity->name);
        $this->assertEquals(1, $entity->version);
        $entity->save();
        $this->conn->clear();

        $restored = $this->conn->getTable('VersioningTest')->find(1);
        self::assertInstanceOf(VersioningTest::class, $restored);
        $this->assertSame('zYne', $restored->name);
        $this->assertSame(3, $restored->version);
        $versions = $this->conn->query('FROM VersioningTestVersion v ORDER BY v.version');
        $this->assertSame(['zYne', 'zYne 2', 'zYne'], array_column($versions->getData(), 'name'));
    }

    public function testDeletingOneRecordKeepsTheOtherRecordsHistory(): void
    {
        $table = $this->conn->getTable('VersioningTest');
        $first = $table->create(['name' => 'original']);
        self::assertInstanceOf(VersioningTest::class, $first);
        $first->save();
        $first->name = 'updated';
        $first->save();
        $second = $table->create(['name' => 'unrelated']);
        self::assertInstanceOf(VersioningTest::class, $second);
        $second->save();
        $this->assertCount(3, $this->conn->query('FROM VersioningTestVersion'));

        $first->delete();
        $this->conn->clear();
        $versions = $this->conn->query('FROM VersioningTestVersion');
        $this->assertCount(1, $versions);
        $this->assertSame((int) $second->id, $versions[0]->id);
        $this->assertSame('unrelated', $versions[0]->name);
    }

    public function testRevertThrowsExceptionForTransientRecords(): void
    {
        $entity = new VersioningTest();

        $this->expectException(Doctrine_Record_Exception::class);
        $entity->revert(1);
    }

    public function testNoAuditLog(): void
    {
        $entity       = new VersioningTest2();
        $entity->name = 'test';
        $entity->save();
        $this->assertEquals(1, $entity->version);
        $entity->name = 'test2';
        $entity->save();
        // With audit logging off, updates leave the initial version unchanged.
        $this->assertEquals(1, $entity->version);
    }

    public function testTableName(): void
    {
        $entity = new VersioningTest3();
        $this->assertEquals('tbl_prefix_comments_version', $entity->getAuditLog()->getTable()->getTableName());
        $this->assertEquals('VersioningTestClass', $entity->getAuditLog()->getTable()->getComponentName());
    }


    public function testNoAuditLogThrowsExceptions(): void
    {
        $entity       = new VersioningTest2();
        $entity->name = 'test';
        $entity->save();
        $entity->name = 'test2';
        $entity->save();

        try {
            $entity->revert(1);
            $this->fail();
        } catch (Exception $e) {
            $this->assertInstanceOf(Exception::class, $e);
            $this->assertEquals('Audit log is turned off, no version history is recorded.', $e->getMessage());
        }
    }
}
