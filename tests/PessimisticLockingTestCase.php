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
 * Doctrine_PessimisticLockingTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('unsorted')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_PessimisticLockingTestCase extends Doctrine_UnitTestCase
{
    private Doctrine_Locking_Manager_Pessimistic $lockingManager;
    private Forum_Entry $entry;

    public function prepareTables(): void
    {
        $this->tables = array('Forum_Category', 'Forum_Board', 'Forum_Thread', 'Forum_Entry', 'Phototag');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->entry         = new Forum_Entry();
        $this->entry->author = 'Bart Simpson';
        $this->entry->topic  = 'I love donuts!';
        $this->entry->save();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->lockingManager = new Doctrine_Locking_Manager_Pessimistic($this->conn);
    }

    public function testInitData(): void
    {
        $this->assertCount(1, $this->conn->query('FROM Forum_Entry'));
    }

    public function testLock(): void
    {
        $locks = $this->lockingManager;
        $this->assertTrue($locks->getLock($this->entry, 'romanb'));
        $this->assertFalse($locks->getLock($this->entry, 'konstav'));
        $this->assertFalse($locks->releaseLock($this->entry, 'konstav'));
        $this->assertSame('romanb', $locks->getLockOwner($this->entry));

        $this->assertTrue($locks->releaseLock($this->entry, 'romanb'));
        $this->assertFalse($locks->releaseLock($this->entry, 'romanb'));
        $this->assertTrue($locks->getLock($this->entry, 'konstav'));
        $this->assertSame('konstav', $locks->getLockOwner($this->entry));
    }

    public function testReleaseAgedLocks(): void
    {
        $locks = $this->lockingManager;
        $this->assertTrue($locks->getLock($this->entry, 'romanb'));
        $this->assertSame(1, $locks->releaseAgedLocks(-1));
        $this->assertSame(0, $locks->releaseAgedLocks(-1));

        $this->assertTrue($locks->getLock($this->entry, 'romanb'));
        $this->assertSame(0, $locks->releaseAgedLocks(-1, 'User'));
        $this->assertSame(1, $locks->releaseAgedLocks(-1, 'Forum_Entry'));

        $this->assertTrue($locks->getLock($this->entry, 'romanb'));
        $this->assertSame(0, $locks->releaseAgedLocks(-1, 'Forum_Entry', 'zyne'));
        $this->assertSame(1, $locks->releaseAgedLocks(-1, 'Forum_Entry', 'romanb'));
    }

    public function testGetLockOwner(): void
    {
        $this->assertTrue($this->lockingManager->getLock($this->entry, 'romanb'));
        $reloaded = $this->conn->getTable('Forum_Entry')->find($this->entry->id);
        $this->assertSame('romanb', $this->lockingManager->getLockOwner($reloaded));
    }

    public function testOwnerCanRenewAnOldLockWithoutCreatingAnotherRow(): void
    {
        $locks = $this->lockingManager;
        $this->assertTrue($locks->getLock($this->entry, 'romanb'));
        $this->conn->exec('UPDATE doctrine_lock_tracking SET timestamp_obtained = 1');
        $this->assertTrue($locks->getLock($this->entry, 'romanb'));
        $this->assertSame(0, $locks->releaseAgedLocks());
        $this->assertSame('romanb', $locks->getLockOwner($this->entry));
        $this->assertSame(1, $this->conn->fetchOne('SELECT COUNT(*) FROM doctrine_lock_tracking'));
    }

    public function testCleanupByOwnerReleasesOnlyOldLocks(): void
    {
        $thread         = new Forum_Thread();
        $thread->closed = 0;
        $thread->save();

        $locks = $this->lockingManager;
        $this->assertTrue($locks->getLock($this->entry, 'romanb'));
        $this->conn->exec('UPDATE doctrine_lock_tracking SET timestamp_obtained = 1');
        $this->assertTrue($locks->getLock($thread, 'konstav'));
        $this->assertSame(0, $locks->releaseAgedLocks(900, null, 'konstav'));
        $this->assertSame(1, $locks->releaseAgedLocks(900, null, 'romanb'));
        $this->assertSame(0, $locks->releaseAgedLocks());
        $this->assertSame('konstav', $locks->getLockOwner($thread));
        $this->assertTrue($locks->getLock($this->entry, 'zyne'));
    }

    public function testCompositeKeyLockCanBeReleasedThroughAReloadedRecord(): void
    {
        $tag           = new Phototag();
        $tag->photo_id = 17;
        $tag->tag_id   = 42;
        $tag->save();
        $this->assertTrue($this->lockingManager->getLock($tag, 'romanb'));

        $this->conn->clear();
        $reloaded = $this->conn->getTable('Phototag')->find(array(17, 42));
        $this->assertSame('romanb', $this->lockingManager->getLockOwner($reloaded));
        $this->assertFalse($this->lockingManager->getLock($reloaded, 'konstav'));
        $this->assertTrue($this->lockingManager->releaseLock($reloaded, 'romanb'));
        $this->assertTrue($this->lockingManager->getLock($tag, 'konstav'));
    }

    public function testRollingBackOuterTransactionUndoesAcquisition(): void
    {
        $this->conn->beginTransaction();
        $this->assertTrue($this->lockingManager->getLock($this->entry, 'romanb'));
        $this->conn->rollback();

        $this->assertTrue($this->lockingManager->getLock($this->entry, 'konstav'));
    }

    public function testRollingBackReleaseRestoresOwner(): void
    {
        $this->assertTrue($this->lockingManager->getLock($this->entry, 'romanb'));
        $this->conn->beginTransaction();
        $this->assertTrue($this->lockingManager->releaseLock($this->entry, 'romanb'));
        $this->conn->rollback();

        $this->assertSame('romanb', $this->lockingManager->getLockOwner($this->entry));
    }
}
