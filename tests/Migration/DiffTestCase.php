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
 * Doctrine_Migration_DiffTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('migration')]
class Doctrine_Migration_DiffTestCase extends Doctrine_UnitTestCase
{
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testIdenticalSchemasKeepForeignKeys(): void
    {
        $schema  = __DIR__ . '/Diff/schema/to.yml';
        $diff    = new Doctrine_Migration_Diff($schema, $schema, new Doctrine_Migration());
        $changes = $diff->generateChanges();
        $this->assertEmpty($changes['dropped_foreign_keys']);
        $this->assertEmpty($changes['created_foreign_keys']);
    }

    public function testTest(): void
    {
        $from           = dirname(__FILE__) . '/Diff/schema/from.yml';
        $to             = dirname(__FILE__) . '/Diff/schema/to.yml';
        $migrationsPath = sys_get_temp_dir() . '/doctrine-migrations-' . bin2hex(random_bytes(8));
        Doctrine_Lib::makeDirectories($migrationsPath);

        $diff    = new Doctrine_Migration_Diff($from, $to, $migrationsPath);
        $changes = $diff->generateChanges();
        $this->assertEquals('homepage', $changes['dropped_tables']['homepage']['tableName']);
        $this->assertEquals('blog_post', $changes['created_tables']['blog_post']['tableName']);
        $this->assertEquals(array('type' => 'integer', 'length' => 8), $changes['created_columns']['profile']['user_id']);
        $this->assertEquals(array('type' => 'integer', 'length' => 8), $changes['dropped_columns']['user']['homepage_id']);
        $this->assertEquals(array('type' => 'integer', 'length' => 8), $changes['dropped_columns']['user']['profile_id']);
        $this->assertEquals(array('type' => 'string', 'length' => 255, 'unique' => true, 'notnull' => true), $changes['changed_columns']['user']['username']);
        $this->assertEquals('user_id', $changes['created_foreign_keys']['profile']['profile_user_id_user_id']['local']);
        $this->assertEquals('user_id', $changes['created_foreign_keys']['blog_post']['blog_post_user_id_user_id']['local']);
        $this->assertEquals('profile_id', $changes['dropped_foreign_keys']['user']['user_profile_id_profile_id']['local']);
        $this->assertEquals('homepage_id', $changes['dropped_foreign_keys']['user']['user_homepage_id_homepage_id']['local']);
        $this->assertEquals(array('fields' => array('user_id')), $changes['created_indexes']['blog_post']['blog_post_user_id']);
        $this->assertEquals(array('fields' => array('user_id')), $changes['created_indexes']['profile']['profile_user_id']);
        $this->assertEquals(array('fields' => array('is_active')), $changes['dropped_indexes']['user']['is_active']);
        $diff->generateMigrationClasses();

        $files = glob($migrationsPath . '/*.php');
        self::assertIsArray($files);
        $this->assertCount(2, $files);
        $this->assertStringContainsString('_version1.php', $files[0]);
        $this->assertStringContainsString('_version2.php', $files[1]);

        $code1 = $this->readFixture($files[0]);
        $this->assertStringContainsString('this->dropTable', $code1);
        $this->assertStringContainsString('this->createTable', $code1);
        $this->assertStringContainsString('this->removeColumn', $code1);
        $this->assertStringContainsString('this->addColumn', $code1);
        $this->assertStringContainsString('this->changeColumn', $code1);

        $code2 = $this->readFixture($files[1]);
        $this->assertStringContainsString('this->dropForeignKey', $code2);
        $this->assertStringContainsString('this->removeIndex', $code2);
        $this->assertStringContainsString('this->addIndex', $code2);
        $this->assertStringContainsString('this->createForeignKey', $code2);

        Doctrine_Lib::removeDirectories($migrationsPath);
    }
}
