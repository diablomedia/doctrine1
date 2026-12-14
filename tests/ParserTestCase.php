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
 * Doctrine_ParserTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('parser')]
class Doctrine_ParserTestCase extends Doctrine_UnitTestCase
{
    public function testGetParserInstance(): void
    {
        $instance = Doctrine_Parser::getParser('Yml');

        $this->assertInstanceOf(Doctrine_Parser_Yml::class, $instance);
    }

    public function testFacadeLoadAndDump(): void
    {
        $file = $this->fixtureDirectory() . '/test.yml';
        Doctrine_Parser::dump(array('test' => 'good job', 'test2' => true, array('testing' => false)), 'yml', $file);
        $array = Doctrine_Parser::load($file, 'yml');

        $this->assertEquals(array('test' => 'good job', 'test2' => true, array('testing' => false)), $array);
    }

    public function testParserSupportsEmbeddingPhpSyntax(): void
    {
        $parser = Doctrine_Parser::getParser('Yml');
        $yml    = "---
test: good job
test2: true
testing: <?php echo 'false'.\"\n\"; ?>
w00t: not now
";
        $data = $parser->doLoad($yml);

        $array = $parser->loadData($data);

        $this->assertEquals(array('test' => 'good job', 'test2' => true, 'testing' => false, 'w00t' => 'not now'), $array);
    }

    public function testParserWritingToDisk(): void
    {
        $parser = Doctrine_Parser::getParser('Yml');
        $file   = $this->fixtureDirectory() . '/test.yml';
        $parser->doDump('test', $file);

        $this->assertEquals('test', file_get_contents($file));
    }

    public function testParserReturningLoadedData(): void
    {
        $parser = Doctrine_Parser::getParser('Yml');
        $result = $parser->doDump('test');

        $this->assertEquals('test', $result);
    }

    public function testXmlParserHandlesNestedAndRepeatedElements(): void
    {
        $xml = '<data><user><name>Alice</name><role>admin</role><role>editor</role><role>author</role></user><empty/></data>';

        $this->assertEquals(array(
            'user' => array(
                'name' => 'Alice',
                'role' => array('admin', 'editor', 'author'),
            ),
            'empty' => '',
        ), Doctrine_Parser::load($xml, 'xml'));
    }

    public function testLoadFromString(): void
    {
        $yml = "---
test: good job
test2: true
testing: <?php echo 'false'.\"\n\"; ?>
w00t: not now
";

        $array = Doctrine_Parser::load($yml, 'yml');

        $this->assertEquals(array('test' => 'good job', 'test2' => true, 'testing' => false, 'w00t' => 'not now'), $array);
    }
}
