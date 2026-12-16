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
 * Doctrine_Export_SchemaTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
class SchemaAliasExportModel extends Doctrine_Record
{
    public function setTableDefinition(): void
    {
        $this->hasColumn('item_code as code', 'string', 32);
    }

    public function setUp(): void
    {
    }
}

#[\PHPUnit\Framework\Attributes\Group('export')]
class Doctrine_Export_SchemaTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';
    protected const MODULE      = 'export';

    /** @var array */
    public $tables = ['Entity',
        'EntityReference',
        'EntityAddress',
        'Email',
        'Phonenumber',
        'Groupuser',
        'Group',
        'User',
        'Album',
        'Song',
        'Element',
        'TestError',
        'Description',
        'Address',
        'Account',
        'Task',
        'Resource',
        'Assignment',
        'ResourceType',
        'ResourceReference'];

    public function testYmlExportWithColumnAliasRoundTrips(): void
    {
        $export = new Doctrine_Export_Schema();
        Doctrine_Core::getTable('SchemaAliasExportModel');
        $yaml = Doctrine_Parser::dump($export->buildSchema(null, ['SchemaAliasExportModel']), 'yml');

        $this->assertStringContainsString("name: 'item_code as code'", $yaml);
        $this->assertStringNotContainsString('alias: code', $yaml);

        $parsed = (new Doctrine_Import_Schema())->buildSchema($yaml, 'yml');
        $this->assertSame(
            'item_code as code',
            $parsed['SchemaAliasExportModel']['columns']['item_code']['name'],
        );

        $dir = sys_get_temp_dir() . '/doctrine_schema_alias_' . uniqid('', true);
        mkdir($dir);
        try {
            (new Doctrine_Import_Schema())->importSchema($yaml, 'yml', $dir, ['SchemaAliasExportModel']);
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            );
            $generated = '';
            foreach ($files as $file) {
                $generated .= file_get_contents($file->getPathname());
            }
            $this->assertStringContainsString(
                "\$this->hasColumn('item_code as code'",
                $generated,
            );
        } finally {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($files as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
            rmdir($dir);
        }
    }

    public function testYmlExport(): void
    {
        $export = new Doctrine_Export_Schema();
        $export->exportSchema('schema-export.yml', 'yml', dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'models', $this->tables);
        $this->assertFileExists('schema-export.yml');
        unlink('schema-export.yml');
    }
}
