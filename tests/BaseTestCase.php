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
 * Doctrine_BaseTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
class Doctrine_BaseTestCase extends Doctrine_UnitTestCase
{
    public function testCopyDirectoryIncludesNestedAndHiddenFiles(): void
    {
        $source = $this->fixtureDirectory() . '/source';
        $target = $this->fixtureDirectory() . '/target';
        mkdir($source . '/nested', 0o700, true);
        file_put_contents($source . '/nested/model.php', 'model');
        file_put_contents($source . '/.config', 'config');

        self::assertTrue(Doctrine_Lib::copyDirectory($source, $target));
        self::assertSame('model', $this->readFixture($target . '/nested/model.php'));
        self::assertSame('config', $this->readFixture($target . '/.config'));
        self::assertTrue(Doctrine_Lib::removeDirectories($target));
        self::assertDirectoryDoesNotExist($target);
        self::assertFileExists($source . '/nested/model.php');
    }

    public function testGetPathDefaultsToTheCanonicalLibraryDirectory(): void
    {
        $this->assertSame(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'lib', Doctrine_Core::getPath());
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testModelLoadingUsesManagerDefaultsUnlessExplicitlyOverridden(): void
    {
        $path = $this->fixtureDirectory();
        mkdir($path . '/Billing');
        file_put_contents($path . '/Billing/Invoice.php', '<?php');
        $this->manager->setAttribute(Doctrine_Core::ATTR_MODEL_LOADING, Doctrine_Core::MODEL_LOADING_PEAR);
        $this->manager->setAttribute(Doctrine_Core::ATTR_MODEL_CLASS_PREFIX, 'App_');

        self::assertSame(['App_Billing_Invoice' => 'App_Billing_Invoice'], Doctrine_Core::loadModels($path));
        self::assertSame(
            ['Invoice' => 'Invoice'],
            Doctrine_Core::loadModels($path, Doctrine_Core::MODEL_LOADING_CONSERVATIVE, ''),
        );
    }

    public function testAggressiveModelLoading(): void
    {
        $path = realpath('ModelLoadingTest/Aggressive');

        $models = Doctrine_Core::loadModels($path, Doctrine_Core::MODEL_LOADING_AGGRESSIVE);

        // Ensure the correct model names were returned
        $this->assertTrue(isset($models['AggressiveModelLoadingUser']) && $models['AggressiveModelLoadingUser'] == 'AggressiveModelLoadingUser');
        $this->assertTrue(isset($models['AggressiveModelLoadingProfile']) && $models['AggressiveModelLoadingProfile'] == 'AggressiveModelLoadingProfile');
        $this->assertTrue(isset($models['AggressiveModelLoadingContact']) && $models['AggressiveModelLoadingContact'] == 'AggressiveModelLoadingContact');

        // Make sure it does not include the base classes
        $this->assertTrue(! isset($models['BaseAggressiveModelLoadingUser']));

        $filteredModels = Doctrine_Core::filterInvalidModels($models);

        $this->assertArrayNotHasKey('BaseAggressiveModelLoadingUser', $filteredModels);
    }

    public function testConservativeModelLoading(): void
    {
        $path = realpath('ModelLoadingTest/Conservative');

        $models = Doctrine_Core::loadModels($path, Doctrine_Core::MODEL_LOADING_CONSERVATIVE);

        $this->assertTrue(! class_exists('ConservativeModelLoadingUser', false));
        $this->assertTrue(! class_exists('ConservativeModelLoadingProfile', false));
        $this->assertTrue(! class_exists('ConservativeModelLoadingContact', false));
        $this->assertTrue(! class_exists('BaseConservativeModelLoadingUser', false));
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testAllModelsAvailable(): void
    {
        Doctrine_Core::loadModels(__DIR__ . '/ModelLoadingTest/Aggressive', Doctrine_Core::MODEL_LOADING_AGGRESSIVE);
        Doctrine_Core::loadModels(__DIR__ . '/ModelLoadingTest/Conservative', Doctrine_Core::MODEL_LOADING_CONSERVATIVE);

        // Ensure models were loaded
        $this->assertTrue(class_exists('AggressiveModelLoadingUser'));
        $this->assertTrue(class_exists('AggressiveModelLoadingProfile'));
        $this->assertTrue(class_exists('AggressiveModelLoadingContact'));
        $this->assertTrue(class_exists('BaseAggressiveModelLoadingUser'));

        $this->assertTrue(class_exists('ConservativeModelLoadingUser', true));
        $this->assertTrue(class_exists('ConservativeModelLoadingProfile', true));
        $this->assertTrue(class_exists('ConservativeModelLoadingContact', true));
        $this->assertTrue(class_exists('BaseConservativeModelLoadingUser', true));
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testModelLoadingCacheInformation(): void
    {
        Doctrine_Core::loadModels(__DIR__ . '/ModelLoadingTest/Aggressive', Doctrine_Core::MODEL_LOADING_AGGRESSIVE);
        Doctrine_Core::loadModels(__DIR__ . '/ModelLoadingTest/Conservative', Doctrine_Core::MODEL_LOADING_CONSERVATIVE);

        // Conservative loading only registers class names until first use.
        class_exists('ConservativeModelLoadingProfile');
        class_exists('ConservativeModelLoadingContact');
        $models = Doctrine_Core::getLoadedModels();

        $this->assertTrue(in_array('AggressiveModelLoadingUser', $models));
        $this->assertTrue(in_array('ConservativeModelLoadingProfile', $models));
        $this->assertTrue(in_array('ConservativeModelLoadingContact', $models));

        $modelFiles = Doctrine_Core::getLoadedModelFiles();
        $this->assertTrue(file_exists($modelFiles['ConservativeModelLoadingUser']));
        $this->assertTrue(file_exists($modelFiles['ConservativeModelLoadingProfile']));
        $this->assertTrue(file_exists($modelFiles['ConservativeModelLoadingContact']));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testGetConnectionByTableName(): void
    {
        // Table-name lookup only searches models that have already been loaded.
        $this->conn->getTable(Tag::class);
        $connectionBefore = Doctrine_Core::getConnectionByTableName('tag');

        Doctrine_Manager::connection(Doctrine_TestDatabase::connect(), 'test_memory');
        Doctrine_Manager::getInstance()->bindComponent('Tag', 'test_memory');

        $connectionAfter = Doctrine_Core::getConnectionByTableName('tag');

        $this->assertEquals('test_memory', $connectionAfter->getName());

        Doctrine_Manager::getInstance()->bindComponent('Tag', $connectionBefore->getName());

        $connectionAfter = Doctrine_Core::getConnectionByTableName('tag');

        $this->assertEquals($connectionBefore->getName(), $connectionAfter->getName());
    }
}
