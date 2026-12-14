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
 * Doctrine_Search_IndexerTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Search_IndexerTestCase extends Doctrine_UnitTestCase
{
    private Doctrine_Search_File $index;

    public function prepareTables(): void
    {
        $this->index  = new Doctrine_Search_File();
        $this->tables = array('FileIndex');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->index->indexDirectory(__DIR__ . '/_files');
    }

    private function matchingUrls(string $keyword): array
    {
        $results = $this->index->search($keyword);
        self::assertIsArray($results);

        return array_column($results, 'url');
    }

    public function testIndexerCanRecursivelyIndexDirectories(): void
    {
        $directory = $this->fixtureDirectory();
        mkdir($directory . '/nested');
        $path = $directory . '/nested/guide.txt';
        file_put_contents($path, 'nestedkeyword');
        $this->index->indexDirectory($directory);

        $this->assertSame(array($path), $this->matchingUrls('nestedkeyword'));
    }

    public function testIndexerAddsFiles(): void
    {
        $this->assertEquals(2, $this->conn->fetchOne('SELECT COUNT(DISTINCT url) FROM file_index'));
    }

    public function testSearchingFiles(): void
    {
        $this->assertEqualsCanonicalizing(
            array(__DIR__ . '/_files/content.html', __DIR__ . '/_files/content.txt'),
            $this->matchingUrls('database')
        );
    }

    public function testReindexingAFileRemovesObsoleteTerms(): void
    {
        $directory = $this->fixtureDirectory();
        $path      = $directory . '/guide.txt';
        file_put_contents($path, 'oldkeyword');
        $this->index->indexDirectory($directory);
        $this->assertSame(array($path), $this->matchingUrls('oldkeyword'));

        file_put_contents($path, 'newkeyword');
        $this->index->indexDirectory($directory);
        $this->assertSame(array(), $this->index->search('oldkeyword'));
        $this->assertSame(array($path), $this->matchingUrls('newkeyword'));
    }
}
