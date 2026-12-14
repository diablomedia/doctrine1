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
 * Doctrine_TransactionTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('transaction')]
class Doctrine_TransactionTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';
    protected const MODULE      = 'transaction';

    protected function useSavepointListener(): TransactionListener
    {
        $this->transaction = new Doctrine_Transaction_Mock();

        $this->listener = new TransactionListener();

        $this->conn->setListener($this->listener);

        return $this->listener;
    }

    public function testInit(): void
    {
        $this->useSavepointListener();
        $this->assertSame($this->listener, $this->conn->getListener());
    }

    public function testCreateSavepointListenersGetInvoked(): void
    {
        $listener = $this->useSavepointListener();
        $this->transaction->beginTransaction('point');

        $this->assertEquals('postSavepointCreate', $listener->pop());
        $this->assertEquals('preSavepointCreate', $listener->pop());
    }

    public function testCommitSavepointListenersGetInvoked(): void
    {
        $listener = $this->useSavepointListener();
        $this->transaction->beginTransaction('point');
        $this->transaction->commit('point');

        $this->assertEquals('postSavepointCommit', $listener->pop());
        $this->assertEquals('preSavepointCommit', $listener->pop());
        $this->assertEquals(0, $this->transaction->getTransactionLevel());
    }

    public function testCommittingAnIntegerSavepointRestoresTheOuterLevel(): void
    {
        $this->useSavepointListener();
        $this->transaction->beginTransaction();
        $this->transaction->beginTransaction(1);
        $this->transaction->commit(1);
        $this->assertSame(1, $this->transaction->getTransactionLevel());
        $this->transaction->commit();
        $this->assertSame(0, $this->transaction->getTransactionLevel());
    }

    public function testNestedSavepoints(): void
    {
        $this->useSavepointListener();
        $this->assertEquals(0, $this->transaction->getTransactionLevel());
        $this->transaction->beginTransaction();
        $this->assertEquals(1, $this->transaction->getTransactionLevel());
        $this->transaction->beginTransaction('point 1');
        $this->assertEquals(2, $this->transaction->getTransactionLevel());
        $this->transaction->beginTransaction('point 2');
        $this->assertEquals(3, $this->transaction->getTransactionLevel());
        $this->transaction->commit('point 2');
        $this->assertEquals(2, $this->transaction->getTransactionLevel());
        $this->transaction->commit('point 1');
        $this->assertEquals(1, $this->transaction->getTransactionLevel());
        $this->transaction->commit();
        $this->assertEquals(0, $this->transaction->getTransactionLevel());
    }

    public function testRollbackSavepointListenersGetInvoked(): void
    {
        $listener = $this->useSavepointListener();
        $this->transaction->beginTransaction('point');
        $this->transaction->rollback('point');

        $this->assertEquals('postSavepointRollback', $listener->pop());
        $this->assertEquals('preSavepointRollback', $listener->pop());
        $this->assertEquals('postSavepointCreate', $listener->pop());
        $this->assertEquals('preSavepointCreate', $listener->pop());
        $this->assertEquals(0, $this->transaction->getTransactionLevel());

        $this->listener = new Doctrine_EventListener();
        $this->conn->setListener($this->listener);
    }

    public function testCreateSavepointIsOnlyImplementedAtDriverLevel(): void
    {
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->transaction->beginTransaction('savepoint');
    }

    public function testReleaseSavepointIsOnlyImplementedAtDriverLevel(): void
    {
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->transaction->commit('savepoint');
    }

    public function testRollbackSavepointIsOnlyImplementedAtDriverLevel(): void
    {
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->transaction->rollback('savepoint');
    }

    public function testSetIsolationIsOnlyImplementedAtDriverLevel(): void
    {
        $this->transaction = new Doctrine_Transaction_Mock();
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->transaction->setIsolation('READ UNCOMMITTED');
    }

    public function testGetIsolationIsOnlyImplementedAtDriverLevel(): void
    {
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->transaction->getIsolation();
    }

    public function testTransactionLevelIsInitiallyZero(): void
    {
        $this->assertEquals(0, $this->transaction->getTransactionLevel());
    }

    public function testSubsequentTransactionsAfterRollback(): void
    {
        try {
            $this->assertEquals(0, $this->transaction->getTransactionLevel());
            $this->assertEquals(0, $this->transaction->getInternalTransactionLevel());
            $this->transaction->beginTransaction();
            $this->assertEquals(1, $this->transaction->getTransactionLevel());
            $this->assertEquals(0, $this->transaction->getInternalTransactionLevel());
            throw new Exception();
        } catch (Exception $e) {
            $this->transaction->rollback();
            $this->assertEquals(0, $this->transaction->getTransactionLevel());
            $this->assertEquals(0, $this->transaction->getInternalTransactionLevel());
            $this->transaction->beginTransaction();
            $this->assertEquals(1, $this->transaction->getTransactionLevel());
            $this->assertEquals(0, $this->transaction->getInternalTransactionLevel());
            $this->transaction->commit();
            $this->assertEquals(0, $this->transaction->getTransactionLevel());
            $this->assertEquals(0, $this->transaction->getInternalTransactionLevel());
        }

        $i = 0;
        while ($i < 5) {
            $this->assertEquals(0, $this->transaction->getTransactionLevel());
            $this->transaction->beginTransaction();
            $this->assertEquals(1, $this->transaction->getTransactionLevel());
            try {
                if ($i == 0) {
                    throw new Exception();
                }
                $this->transaction->commit();
            } catch (Exception $e) {
                $this->transaction->rollback();
                $this->assertEquals(0, $this->transaction->getTransactionLevel());
            }
            ++$i;
        }
    }

    public function testGetStateReturnsStateConstant(): void
    {
        $this->assertEquals(Doctrine_Transaction::STATE_SLEEP, $this->transaction->getState());
    }

    public function testCommittingWithNoActiveTransactionThrowsException(): void
    {
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->transaction->commit();
    }

    public function testExceptionIsThrownWhenUsingRollbackOnNotActiveTransaction(): void
    {
        $this->expectException(Doctrine_Transaction_Exception::class);
        $this->transaction->rollback();
    }

    public function testBeginTransactionStartsNewTransaction(): void
    {
        $this->transaction->beginTransaction();

        $this->assertEquals('BEGIN TRANSACTION', $this->adapter->pop());
    }

    public function testCommitMethodCommitsCurrentTransaction(): void
    {
        $this->transaction->beginTransaction();
        $this->transaction->commit();

        $this->assertEquals('COMMIT', $this->adapter->pop());
    }
    public function testNestedTransaction(): void
    {
        $conn = Doctrine_Manager::connection();

        try {
            $conn->beginTransaction();

            // Create new client
            $user = new User();
            $user->set('name', 'Test User');
            $user->save();

            // Create new credit card
            $phonenumber = new Phonenumber();
            $phonenumber->set('entity_id', $user->get('id'));
            $phonenumber->set('phonenumber', '123 123');
            $phonenumber->save();

            $conn->commit();
        } catch (Exception $e) {
            $conn->rollback();
            throw $e;
        }

        $this->assertTrue($user->id > 0);
        $this->assertTrue($phonenumber->id > 0);
    }

    public function testAddDuplicateRecordToTransactionShouldSkipSecond(): void
    {
        $transaction = new Doctrine_Transaction();
        $user        = new User();
        $transaction->addInvalid($user);
        $this->assertCount(1, $transaction->getInvalid());
        $transaction->addInvalid($user);
        $this->assertCount(1, $transaction->getInvalid());
    }
}
class TransactionListener extends Doctrine_EventListener
{
    /** @var array */
    protected $_messages = array();

    public function preTransactionCommit(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;

        $event->skipOperation();
    }
    public function postTransactionCommit(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;
    }

    public function preTransactionRollback(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;

        $event->skipOperation();
    }
    public function postTransactionRollback(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;
    }

    public function preTransactionBegin(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;

        $event->skipOperation();
    }
    public function postTransactionBegin(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;
    }


    public function preSavepointCommit(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;

        $event->skipOperation();
    }
    public function postSavepointCommit(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;
    }

    public function preSavepointRollback(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;

        $event->skipOperation();
    }
    public function postSavepointRollback(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;
    }

    public function preSavepointCreate(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;

        $event->skipOperation();
    }

    public function postSavepointCreate(Doctrine_Event $event)
    {
        $this->_messages[] = __FUNCTION__;
    }

    public function pop(): mixed
    {
        return array_pop($this->_messages);
    }
}
