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
 * Doctrine_ExportTestCase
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
class Doctrine_ExportTestCase extends Doctrine_UnitTestCase
{
    protected const MOCK_DRIVER = 'Sqlite';
    protected const MODULE      = 'export';

    public function testCreateTableThrowsExceptionWithoutValidTableName(): void
    {
        $this->expectException(Doctrine_Export_Exception::class);
        $this->export->createTable(0, [], []);
    }
    public function testCreateTableThrowsExceptionWithEmptyFieldsArray(): void
    {
        $this->expectException(Doctrine_Export_Exception::class);
        $this->export->createTable('sometable', [], []);
    }
    public function testDropConstraintExecutesSql(): void
    {
        $this->export->dropConstraint('sometable', 'relevancy');

        $this->assertEquals('ALTER TABLE sometable DROP CONSTRAINT relevancy', $this->adapter->pop());
    }
    public function testIndexDeclarationRecognizesUniqueRegardlessOfCase(): void
    {
        $fields = ['fields' => ['code', 'name']];
        self::assertSame('UNIQUE INDEX by_code (code, name)', $this->export->getIndexDeclaration('by_code', $fields + ['type' => 'UniQue']));
        $this->expectException(Doctrine_Export_Exception::class);
        $this->export->getIndexDeclaration('by_code', $fields + ['type' => 'unknown']);
    }

    public function testCreateIndexExecutesSql(): void
    {
        $this->export->createIndex('sometable', 'relevancy', ['fields' => ['title' => [], 'content' => []]]);

        $this->assertEquals('CREATE INDEX relevancy_idx ON sometable (title, content)', $this->adapter->pop());
    }

    public function testDropIndexExecutesSql(): void
    {
        $this->export->dropIndex('sometable', 'relevancy');

        $this->assertEquals('DROP INDEX relevancy_idx', $this->adapter->pop());
    }
    public function testDropTableExecutesSql(): void
    {
        $this->export->dropTable('sometable');

        $this->assertEquals('DROP TABLE sometable', $this->adapter->pop());
    }
    public function testRecordIsExportedProperly(): void
    {
        $sql = $this->export->exportClassesSql(['Email']);
        $this->assertStringContainsString('CREATE TABLE email', implode("\n", $sql));
    }
    public function testExport(): void
    {
        $this->export->exportClasses(['Email']);
        $this->assertStringContainsString('CREATE TABLE email', implode("\n", $this->adapter->getAll()));
    }
    public function testDropDottedForeignKey(): void
    {
        $this->export->dropForeignKey('sometable', 'normal_foreign_key');
        $this->assertEquals('ALTER TABLE sometable DROP CONSTRAINT normal_foreign_key', $this->adapter->pop());

        $this->export->dropForeignKey('sometable', 'dotted.foreign.key');
        $this->assertEquals('ALTER TABLE sometable DROP CONSTRAINT dotted_foreign_key', $this->adapter->pop());
    }
}
