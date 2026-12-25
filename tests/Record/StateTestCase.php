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
 * Doctrine_Record_StateTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('record')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Record_StateTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = ['Email', 'Entity'];

        parent::prepareTables();
    }

    public function prepareData(): void {}

    public function testExistsDistinguishesTransientAndPersistentStates(): void
    {
        $user = new User();
        foreach ([Doctrine_Record::STATE_TCLEAN, Doctrine_Record::STATE_TDIRTY, Doctrine_Record::STATE_TLOCKED] as $state) {
            $user->state($state);
            self::assertFalse($user->exists(), "State $state");
        }

        foreach ([Doctrine_Record::STATE_CLEAN, Doctrine_Record::STATE_DIRTY, Doctrine_Record::STATE_PROXY, Doctrine_Record::STATE_LOCKED] as $state) {
            $user->state($state);
            self::assertTrue($user->exists(), "State $state");
        }
    }

    public function testRecordWithoutAnInitialStateDoesNotExist(): void
    {
        $user = (new ReflectionClass(User::class))->newInstanceWithoutConstructor();
        self::assertFalse($user->exists());
    }

    public function testAssigningAutoincId(): void
    {
        $user = new User();

        $this->assertEquals(null, $user->id);

        $user->name = 'zYne';

        $user->save();

        $this->assertEquals(1, $user->id);

        $user->id = 2;

        $this->assertEquals(2, $user->id);

        $user->save();
    }
}
