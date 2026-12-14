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
 * Doctrine_TaskTestCase
 *
 * N.B. Invalid task classes are loaded just-in-time to avoid clashes with the CLI tests.  Other test-specific
 * subclasses are declared at the bottom of this file.
 *
 * @package     Doctrine
 * @author      Dan Bettles <danbettles@yahoo.co.uk>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('cli')]
class Doctrine_TaskTestCase extends Doctrine_UnitTestCase
{
    public function setUp(): void
    {
    }

    public function tearDown(): void
    {
    }

    public function testDerivetasknameReturnsTheNameOfATaskFromItsClassName(): void
    {
        $this->assertEquals('migrate', Doctrine_Task::deriveTaskName('Doctrine_Task_Migrate'));
        $this->assertEquals('create-db', Doctrine_Task::deriveTaskName('Doctrine_Task_CreateDb'));
        $this->assertEquals('generate-models-db', Doctrine_Task::deriveTaskName('Doctrine_Task_GenerateModelsDb'));
        $this->assertEquals('custom-task', Doctrine_Task::deriveTaskName('CustomTask'));

        /*
         * PHP 5.3-specific tests
         *
         * One would hope that authors of custom tasks would name their tasks manually, but since we can't guarantee
         * anything, we'll have to _try_ to create a sensible name
         */
        $this->assertEquals('fully-qualified-custom-task', Doctrine_Task::deriveTaskName('fully\qualified\CustomTask'));
        //$this->assertEquals('fully-qualified-custom-task', Doctrine_Task::deriveTaskName('fully\qualified\Doctrine_Task_CustomTask'));
    }

    public function testNameByDefaultIsDerivedFromTheNameOfTheClass(): void
    {
        $oTask = new Doctrine_Task_TestCase_TestTask001();
        $this->assertEquals('test-case--test-task001', $oTask->taskName);  /*@todo Temporary, maybe*/
        $this->assertEquals('test-case--test-task001', $oTask->getTaskName());
    }

    public function testSettasknameSetsTheNameOfTheTask(): void
    {
        $oTask = new Doctrine_Task_TestCase_TestTask002();
        $this->assertEquals('better-task-name', $oTask->getTaskName());
    }

    /**
     * Loads a PHP fixture from the directory for this test case
     *
     * @ignore
     * @param string $basename
     */
    protected function loadPhpFixture($basename): void
    {
        require_once(dirname(__FILE__) . '/TaskTestCase/' . $basename);
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testSettasknameThrowsAnExceptionIfTheTaskNameIsInvalid(): void
    {
        $this->loadPhpFixture('TestTask006.php');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The task name "invalid_task_name", in Doctrine_Task_TestCase_TestTask006, is invalid');
        new Doctrine_Task_TestCase_TestTask006();
    }

    //This gives us a way to set an alternate task name that's in keeping with how we currently set-up tasks
    public function testDoesNotAutomaticallySetTheNameOfTheTaskIfItWasSetManually(): void
    {
        $oTask = new Doctrine_Task_TestCase_TestTask003();
        $this->assertEquals('better-task-name', $oTask->getTaskName());
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testThrowsAnExceptionIfTheTaskNameIsInvalid(): void
    {
        $this->loadPhpFixture('TestTask004.php');
        $this->loadPhpFixture('TestTask005.php');

        $aClassWithInvalidTaskName = array(
            'Doctrine_Task_TestCase_TestTask004' => '-invalid-task-name',
            'Doctrine_Task_TestCase_TestTask005' => 'another invalid task name',
        );

        $numPasses = 0;

        foreach ($aClassWithInvalidTaskName as $classWithInvalidTaskName => $invalidTaskName) {
            try {
                new $classWithInvalidTaskName();
            } catch (InvalidArgumentException $e) {
                if ($e->getMessage() == "The task name \"{$invalidTaskName}\", in {$classWithInvalidTaskName}, is invalid") {
                    $numPasses++;
                }
            }
        }

        $this->assertSame(count($aClassWithInvalidTaskName), $numPasses);
    }
}

class Doctrine_Task_TestCase_TestTask001 extends Doctrine_Task
{
    public function execute()
    {
    }
}

class Doctrine_Task_TestCase_TestTask002 extends Doctrine_Task
{
    public function __construct()
    {
        $this->setTaskName('better-task-name');
    }

    public function execute()
    {
    }
}

class Doctrine_Task_TestCase_TestTask003 extends Doctrine_Task
{
    public $taskName = 'better-task-name';

    public function execute()
    {
    }
}
