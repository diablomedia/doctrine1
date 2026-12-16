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
 * Doctrine_CliTestCase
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
class Doctrine_CliTestCase extends Doctrine_UnitTestCase
{
    /**
     * @ignore
     * @var string
     */
    protected $fixturesPath;

    /**
     * The names of some of the Doctrine Task classes
     *
     * @ignore
     * @var array
     */
    protected $doctrineTaskClassName = [
        'Doctrine_Task_CreateDb'         => 'create-db',
        'Doctrine_Task_Migrate'          => 'migrate',
        'Doctrine_Task_GenerateModelsDb' => 'generate-models-db',
    ];

    /**
     * @ignore
     * @return string
     */
    protected function getFixturesPath()
    {
        if (! isset($this->fixturesPath)) {
            $this->fixturesPath = __DIR__ . '/CliTestCase';
        }

        return $this->fixturesPath;
    }

    public function setUp(): void {}

    public function tearDown(): void {}

    public function testColorFormatterDisablesColorsForNonTerminalStreams(): void
    {
        $stream = fopen('php://memory', 'w+');
        self::assertIsResource($stream);
        try {
            self::assertFalse((new Doctrine_Cli_AnsiColorFormatter())->supportsColors($stream));
        } finally {
            fclose($stream);
        }
    }

    public function testTheNameOfTheTaskBaseClassNameIsStoredInAClassConstant(): void
    {
        $this->assertFalse(is_null(constant('Doctrine_Cli::TASK_BASE_CLASS')));
    }

    public function testGetconfigReturnsTheArrayUsedToConstructTheInstance(): void
    {
        $config = ['foo' => 'bar', 'baz' => 'bip'];
        $cli    = new Doctrine_Cli_TestCase_PassiveCli($config);
        $this->assertEquals($config, $cli->getConfig());
    }

    public function testIsConstructedWithAnEmptyConfigArrayByDefault(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();
        $this->assertEquals([], $cli->getConfig());
    }

    public function testGetconfigReturnsTheArraySetWithSetconfig(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();

        $this->assertEquals([], $cli->getConfig());

        $config = ['foo' => 'bar', 'baz' => 'bip'];
        $cli->setConfig($config);
        $this->assertEquals($config, $cli->getConfig());
    }

    public function testGetformatterReturnsTheFormatterUsedToConstructTheInstance(): void
    {
        $formatter = new Doctrine_Cli_Formatter();
        $cli       = new Doctrine_Cli_TestCase_PassiveCli([], $formatter);
        $this->assertSame($formatter, $cli->getFormatter());
    }

    public function testFormatterFormatsSectionsWithALeftAlignedSectionName(): void
    {
        $formatter = new Doctrine_Cli_Formatter();

        $this->assertEquals('>> abc       message', $formatter->formatSection('abc', 'message'));
    }

    public function testIsConstructedWithAnAnsiColourFormatterByDefault(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();
        $this->assertInstanceOf(Doctrine_Cli_AnsiColorFormatter::class, $cli->getFormatter());
    }

    public function testGetformatterReturnsTheFormatterSetWithSetformatter(): void
    {
        $cli       = new Doctrine_Cli_TestCase_PassiveCli();
        $formatter = new Doctrine_Cli_Formatter();
        $cli->setFormatter($formatter);
        $this->assertSame($formatter, $cli->getFormatter());
    }

    public function testHasconfigvalueReturnsTrueIfTheElementInTheConfigHasTheSpecifiedValue(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli(['foo' => 'bar', 'true' => true]);

        $this->assertTrue($cli->hasConfigValue('foo', 'bar'));
        $this->assertFalse($cli->hasConfigValue('foo', 'baz'));

        $this->assertTrue($cli->hasConfigValue('true', 1));
        $this->assertTrue($cli->hasConfigValue('true', true));
        $this->assertFalse($cli->hasConfigValue('true', 1, true));
        $this->assertTrue($cli->hasConfigValue('true', true, true));

        $this->assertFalse($cli->hasConfigValue('missing', 'anything'));
    }

    public function testHasconfigvalueReturnsTrueIfTheElementInTheConfigIsSetAndAValueWasNotSpecified(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli(['foo' => 'bar']);
        $this->assertTrue($cli->hasConfigValue('foo'));
        $this->assertFalse($cli->hasConfigValue('baz'));
    }

    public function testGetconfigvalueReturnsTheValueOfTheSpecifiedElementInTheConfig(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli(['foo' => 'bar']);
        $this->assertEquals('bar', $cli->getConfigValue('foo'));
    }

    public function testGetconfigvalueThrowsAnExceptionIfTheSpecifiedElementDoesNotExistInTheConfig(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();

        $key = 'anything';

        $this->expectException(OutOfBoundsException::class);
        $this->expectExceptionMessage("The element \"{$key}\" does not exist in the config");
        $cli->getConfigValue($key);
    }

    public function testGetconfigvalueReturnsTheDefaultValueIfTheSpecifiedElementDoesNotExistInTheConfig(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();
        $this->assertEquals('default', $cli->getConfigValue('anything', 'default'));
    }

    public function testGetregisteredtasksReturnsTheArraySetWithSetregisteredtasks(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();

        $this->assertEquals([], $cli->getRegisteredTasks());

        $registeredTask = ['Doctrine_Task_CreateDb' => 'anything'];
        $cli->setRegisteredTasks($registeredTask);
        $this->assertEquals($registeredTask, $cli->getRegisteredTasks());
    }

    public function testPrintTasksMatchesNumericNamesLikeTaskRegistration(): void
    {
        $cli            = new Doctrine_Cli_TestCase_PassiveCli([], new Doctrine_Cli_Formatter());
        $task           = new Doctrine_Cli_TestCase_TestTask01();
        $task->taskName = '007';
        $cli->setRegisteredTasks([$task::class => $task]);

        self::assertTrue($cli->taskNameIsRegistered('7'));
        $this->expectOutputRegex('/\b007\b/');
        $cli->printTasks('7');
    }

    public function testTaskclassisregisteredReturnsTrueIfTheSpecifiedClassIsRegistered(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();

        $this->assertFalse($cli->taskClassIsRegistered('Doctrine_Task_CreateDb'));
        $this->assertFalse($cli->taskClassIsRegistered('Doctrine_Task_DropDb'));

        $cli->setRegisteredTasks(['Doctrine_Task_CreateDb' => 'anything']);
        $this->assertTrue($cli->taskClassIsRegistered('Doctrine_Task_CreateDb'));
        $this->assertFalse($cli->taskClassIsRegistered('Doctrine_Task_DropDb'));
    }

    public function testTasknameisregisteredReturnsTrueIfATaskWithTheSpecifiedNameIsRegistered(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();

        $expectedClassName = 'Doctrine_Cli_TestCase_TestTask01';
        $task              = new $expectedClassName();
        $expectedTaskName  = $task->getTaskName();

        $this->assertFalse($cli->taskNameIsRegistered($expectedTaskName));

        $cli->setRegisteredTasks([$expectedClassName => $task]);
        $this->assertTrue($cli->taskNameIsRegistered($expectedTaskName, $actualClassName));
        $this->assertEquals($expectedClassName, $actualClassName);
    }

    public function testDoctrineTaskClassesAreNotAlreadyLoaded(): void
    {
        foreach ($this->doctrineTaskClassName as $taskClassName) {
            $this->assertFalse(class_exists($taskClassName, false));
        }
    }

    //Apologies for this cheap, non-atomic test - this area needs some more work once this round of refactoring's done
    public function testAutomaticallyIncludesAndRegistersDoctrineTasks(): void
    {
        $cli = new Doctrine_Cli_TestCase_EmptyCli(['autoregister_custom_tasks' => false]);

        //Make sure those Doctrine core Tasks are loaded
        foreach ($this->doctrineTaskClassName as $className => $taskName) {
            $this->assertTrue(class_exists($className, false));
            $this->assertTrue($cli->taskClassIsRegistered($className));
        }

        //Now, make sure we haven't registered any custom Tasks
        $this->assertFalse($cli->taskClassIsRegistered('Doctrine_Cli_TestCase_EmptyTask'));
    }

    public function testByDefaultAutomaticallyRegistersIncludedCustomTasks(): void
    {
        $cli = new Doctrine_Cli_TestCase_EmptyCli();
        $this->assertTrue($cli->taskClassIsRegistered('Doctrine_Cli_TestCase_EmptyTask'));
    }

    public function testRegistertaskclassRegistersTheSpecifiedClass(): void
    {
        $cli = new Doctrine_Cli_TestCase_EmptyCli();

        $this->assertFalse($cli->taskClassIsRegistered('Doctrine_Cli_TestCase_TestTask02'));

        require_once($this->getFixturesPath() . '/TestTask02.php');
        $cli->registerTaskClass('Doctrine_Cli_TestCase_TestTask02');
        $this->assertTrue($cli->taskClassIsRegistered('Doctrine_Cli_TestCase_TestTask02'));

        //Nothing should happen if we attempt to register a registered class
        $cli->registerTaskClass('Doctrine_Cli_TestCase_TestTask02');
        $this->assertTrue($cli->taskClassIsRegistered('Doctrine_Cli_TestCase_TestTask02'));
    }

    public function testRegistertaskclassThrowsAnExceptionIfTheSpecifiedClassIsNotLoaded(): void
    {
        $cli = new Doctrine_Cli_TestCase_EmptyCli();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The task class "anything" does not exist');
        $cli->registerTaskClass('anything');
    }

    public function testRegistertaskclassThrowsAnExceptionIfTheSpecifiedClassIsNotATask(): void
    {
        $cli = new Doctrine_Cli_TestCase_EmptyCli();

        $thisClassName = get_class($this);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("The class \"{$thisClassName}\" is not a Doctrine Task");
        $cli->registerTaskClass($thisClassName);
    }

    /*
     * Exists only to ensure the method behaves the same as it did before refactoring
     */
    public function testLoadtasksThrowsAnExceptionIfTheSpecifiedDirectoryDoesNotExist(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();

        $directory = $this->getFixturesPath() . '/foo';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("The directory \"{$directory}\" does not exist");
        $cli->loadTasks($directory);
    }

    /*
     * Exists (mostly) to ensure the method behaves the same as it did before refactoring
     */
    public function testLoadtasksLoadsDoctrineStyleTasksFromTheSpecifiedDirectory(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli();

        $this->assertEquals([], $cli->getRegisteredTasks());

        $loadedTaskName   = $cli->loadTasks($this->getFixturesPath() . '/' . __FUNCTION__);
        $expectedTaskName = ['doctrine-style-task' => 'doctrine-style-task'];
        $this->assertEquals($expectedTaskName, $loadedTaskName);

        $registeredTasks = $cli->getRegisteredTasks();

        $this->assertTrue(isset($registeredTasks['Doctrine_Task_DoctrineStyleTask']));

        $this->assertFalse(isset($registeredTasks['Doctrine_Cli_TestCase_InvalidClassNameForATask']));
        $this->assertFalse(isset($registeredTasks['Doctrine_Task_TaskDeclaredInAnIncFile']));
        self::assertFalse(class_exists('Doctrine_Task_TaskDeclaredInAnIncFile', false));
    }

    /*
     * Exists only to ensure the method behaves the same as it did before refactoring
     */
    public function testLoadtasksReturnsAnArrayOfTaskNames(): void
    {
        $cli              = new Doctrine_Cli_TestCase_EmptyCli();
        $loadedTaskNames  = $cli->loadTasks();
        $expectedTaskName = array_combine($this->doctrineTaskClassName, $this->doctrineTaskClassName);
        $this->assertEquals($expectedTaskName, array_intersect_assoc($expectedTaskName, $loadedTaskNames));
    }

    /*
     * Exists only to ensure the method behaves the same as it did before refactoring
     */
    public function testGetloadedtasksReturnsAnArrayOfTaskNames(): void
    {
        $cli              = new Doctrine_Cli_TestCase_EmptyCli();
        $loadedTaskNames  = $cli->getLoadedTasks();
        $expectedTaskName = array_combine($this->doctrineTaskClassName, $this->doctrineTaskClassName);
        $this->assertEquals($expectedTaskName, array_intersect_assoc($expectedTaskName, $loadedTaskNames));
    }

    /*
     * Exists only to ensure the method behaves the same as it did before refactoring
     */
    public function test_gettaskclassfromargsReturnsTheNameOfTheClassAssociatedWithTheSpecifiedTask(): void
    {
        $cli = new Doctrine_Cli_TestCase_PassiveCli02();
        $this->assertEquals('Doctrine_Task_TaskName', $cli->_getTaskClassFromArgs(['scriptName', 'task-name']));
    }

    #[\PHPUnit\Framework\Attributes\TestWith([['doctrine'], "doctrine sample\n"])]
    #[\PHPUnit\Framework\Attributes\TestWith([['doctrine', 'help'], "doctrine sample - Sample task\n\n"])]
    public function testOnlyExplicitHelpIncludesTaskDescriptions(array $arguments, string $listing): void
    {
        $task = new Doctrine_Cli_TestCase_EmptyTask();
        $task->taskName = 'sample';
        $task->description = 'Sample task';
        $cli = new Doctrine_Cli_TestCase_PassiveCli([], new Doctrine_Cli_Formatter());
        $cli->setRegisteredTasks([$task]);

        $this->expectOutputString("Doctrine Command Line Interface\n\n" . $listing);
        $cli->run($arguments);
    }

    public function testRunByDefaultDoesNotThrowExceptions(): void
    {
        //Hide printed output from the CLI
        $this->expectOutputRegex('/Foo/');

        $cli = new Doctrine_Cli_TestCase_NoisyCli();
        $cli->run([]);

        $cli = new Doctrine_Cli_TestCase_NoisyCli(['rethrow_exceptions' => false]);
        $cli->run([]);

        $cli = new Doctrine_Cli_TestCase_NoisyCli(['rethrow_exceptions' => 0]);
        $cli->run([]);
    }

    public function testRunThrowsExceptionsIfTheCliWasConstructedWithTheRethrowexceptionsOptionSetToTrue(): void
    {
        //Hide printed output from the CLI
        $cli = new Doctrine_Cli_TestCase_NoisyCli(['rethrow_exceptions' => true]);
        $this->expectException(Doctrine_Cli_TestCase_Exception::class);
        $this->expectExceptionMessageMatches('/Foo\W+/');
        $cli->run([]);
    }

    public function testGettaskinstanceReturnsTheTaskSetWithSettaskinstance(): void
    {
        $cli  = new Doctrine_Cli_TestCase_PassiveCli();
        $task = new Doctrine_Cli_TestCase_EmptyTask();
        $cli->setTaskInstance($task);
        $this->assertSame($task, $cli->getTaskInstance());
    }
}

class Doctrine_Cli_TestCase_PassiveCli extends Doctrine_Cli
{
    protected function includeAndRegisterTaskClasses() {}
}

class Doctrine_Cli_TestCase_EmptyCli extends Doctrine_Cli {}

class Doctrine_Cli_TestCase_EmptyTask extends Doctrine_Task
{
    public function execute() {}
}

class Doctrine_Cli_TestCase_PassiveCli02 extends Doctrine_Cli_TestCase_PassiveCli
{
    public function _getTaskClassFromArgs(array $args)
    {
        return parent::_getTaskClassFromArgs($args);
    }
}

class Doctrine_Cli_TestCase_Exception extends Exception {}

class Doctrine_Cli_TestCase_NoisyCli extends Doctrine_Cli_TestCase_PassiveCli
{
    protected function _run(array $args)
    {
        throw new Doctrine_Cli_TestCase_Exception('Foo');
    }
}

class Doctrine_Cli_TestCase_TestTask01 extends Doctrine_Task
{
    public function execute() {}
}
