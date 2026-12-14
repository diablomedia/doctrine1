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
 * Doctrine_EventListenerTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('event_listener')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_EventListenerTestCase extends Doctrine_UnitTestCase
{
    /** @var Doctrine_EventListener_TestLogger */
    private $logger;


    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('EventListenerTest');
        parent::prepareTables();
    }

    public function testSetListener(): void
    {
        $this->logger = new Doctrine_EventListener_TestLogger();

        $e = new EventListenerTest;

        $e->getTable()->setListener($this->logger);

        $e->name = 'listener';
        $e->save();

        $this->assertEquals($e->getTable()->getListener(), $this->logger);
    }

    /**
    public function testOnLoad() {
        $this->logger->clear();
        $this->assertEquals($this->connection->getTable('EventListenerTest')->getListener(), $this->logger);
        $this->connection->clear();

        $e = $this->connection->getTable('EventListenerTest')->find(1);


        $this->assertEquals($e->getTable()->getListener(), $this->logger);

        $this->assertEquals($this->logger->pop(), 'onLoad');
        $this->assertEquals($this->logger->pop(), 'onPreLoad');
    }

    public function testOnCreate() {
        $e = new EventListenerTest;


        $e->setListener($this->logger);
        $this->logger->clear();
        $e = new EventListenerTest;

        $this->assertEquals($this->logger->pop(), 'onCreate');
        $this->assertEquals($this->logger->pop(), 'onPreCreate');
        $this->assertEquals($this->logger->count(), 0);
    }
    public function testOnSleepAndOnWakeUp() {
        $e = new EventListenerTest;

        $this->logger->clear();

        $s = serialize($e);

        $this->assertEquals($this->logger->pop(), 'onSleep');
        $this->assertEquals($this->logger->count(), 0);

        $e = unserialize($s);

        $this->assertEquals($this->logger->pop(), 'onWakeUp');
        $this->assertEquals($this->logger->count(), 0);
    }
    public function testTransaction() {
        $e = new EventListenerTest();
        $e->name = "test 1";

        $this->logger->clear();

        $e->save();

        $this->assertEquals($this->logger->pop(), 'onSave');
        $this->assertEquals($this->logger->pop(), 'onInsert');
        $this->assertEquals($this->logger->pop(), 'onPreInsert');
        $this->assertEquals($this->logger->pop(), 'onPreSave');

        $e->name = "test 2";

        $e->save();

        $this->assertEquals($this->logger->pop(), 'onSave');
        $this->assertEquals($this->logger->pop(), 'onUpdate');
        $this->assertEquals($this->logger->pop(), 'onPreUpdate');
        $this->assertEquals($this->logger->pop(), 'onPreSave');

        $this->logger->clear();

        $e->delete();

        $this->assertEquals($this->logger->pop(), 'onDelete');
        $this->assertEquals($this->logger->pop(), 'onPreDelete');
    }
    public function testTransactionWithConnectionListener() {
        $e = new EventListenerTest();
        $e->getTable()->getConnection()->setListener($this->logger);

        $e->name = "test 2";

        $this->logger->clear();

        $e->save();

        $this->assertEquals($this->logger->pop(), 'onTransactionCommit');
        $this->assertEquals($this->logger->pop(), 'onPreTransactionCommit');
        $this->assertEquals($this->logger->pop(), 'onSave');
        $this->assertEquals($this->logger->pop(), 'onInsert');
        $this->assertEquals($this->logger->pop(), 'onPreInsert');
        $this->assertEquals($this->logger->pop(), 'onPreSave');

        $this->assertEquals($this->logger->pop(), 'onTransactionBegin');
        $this->assertEquals($this->logger->pop(), 'onPreTransactionBegin');

        $e->name = "test 1";

        $e->save();

        $this->assertEquals($this->logger->pop(), 'onTransactionCommit');
        $this->assertEquals($this->logger->pop(), 'onPreTransactionCommit');
        $this->assertEquals($this->logger->pop(), 'onSave');
        $this->assertEquals($this->logger->pop(), 'onUpdate');
        $this->assertEquals($this->logger->pop(), 'onPreUpdate');
        $this->assertEquals($this->logger->pop(), 'onPreSave');

        $this->assertEquals($this->logger->pop(), 'onTransactionBegin');
        $this->assertEquals($this->logger->pop(), 'onPreTransactionBegin');

        $this->logger->clear();

        $e->delete();

        $this->assertEquals($this->logger->pop(), 'onTransactionCommit');
        $this->assertEquals($this->logger->pop(), 'onPreTransactionCommit');
        $this->assertEquals($this->logger->pop(), 'onDelete');

        $this->assertEquals($this->logger->pop(), 'onPreDelete');
        $this->assertEquals($this->logger->pop(), 'onTransactionBegin');
        $this->assertEquals($this->logger->pop(), 'onPreTransactionBegin');

        $this->connection->setListener(new Doctrine_EventListener());
    }
    */
}

class Doctrine_EventListener_TestLogger implements Doctrine_Overloadable, Countable
{
    /** @var array */
    private $messages = array();

    public function __call($m, $a)
    {
        $this->messages[] = $m;

        return null;
    }
    public function pop(): mixed
    {
        return array_pop($this->messages);
    }
    public function clear(): void
    {
        $this->messages = array();
    }
    public function getAll(): array
    {
        return $this->messages;
    }
    #[\ReturnTypeWillChange]
    public function count()
    {
        return count($this->messages);
    }
}
