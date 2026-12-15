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
        Doctrine_Core::getTable('ColumnAliasTest');
        $yaml = Doctrine_Parser::dump($export->buildSchema(null, ['ColumnAliasTest']), 'yml');

        $this->assertStringContainsString("name: 'another_column as anotherField'", $yaml);
        $this->assertStringNotContainsString('alias: anotherField', $yaml);

        $parsed = (new Doctrine_Import_Schema())->buildSchema($yaml, 'yml');
        $this->assertSame(
            'another_column as anotherField',
            $parsed['ColumnAliasTest']['columns']['another_column']['name'],
        );
        $this->assertSame('column1 as alias1', $parsed['ColumnAliasTest']['columns']['column1']['name']);
    }

    public function testYmlExport(): void
    {
        $export = new Doctrine_Export_Schema();
        $export->exportSchema('schema-export.yml', 'yml', dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'models', $this->tables);
        $this->assertFileExists('schema-export.yml');
        unlink('schema-export.yml');
    }
}
