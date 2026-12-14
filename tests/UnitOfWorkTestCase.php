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
 * Doctrine_UnitOfWorkTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('core')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_UnitOfWorkTestCase extends Doctrine_UnitTestCase
{
    private const FORUM_ORDER = ['Forum_Category', 'Forum_Board', 'Forum_Thread', 'Forum_Entry'];
    private $correct2 = array(
              0 => 'Resource',
              1 => 'Task',
              2 => 'ResourceType',
              3 => 'Assignment',
              4 => 'ResourceReference',
            );
    public function testbuildFlushTree(): void
    {
        $task = new Task();

        $tree = $this->unitOfWork->buildFlushTree(array('Task'));
        $this->assertEquals(array('Task'), $tree);

        $tree = $this->unitOfWork->buildFlushTree(array('Task','Resource'));
        $this->assertEquals(array('Task', 'Resource', 'Assignment'), $tree);

        $tree = $this->unitOfWork->buildFlushTree(array('Task', 'Assignment', 'Resource'));
        $this->assertEquals(array('Task', 'Resource', 'Assignment'), $tree);

        $tree = $this->unitOfWork->buildFlushTree(array('Assignment', 'Task', 'Resource'));
        $this->assertEquals(array('Resource', 'Task', 'Assignment'), $tree);
    }
    public function testbuildFlushTree2(): void
    {

        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Board'));
        $this->assertEquals(array('Forum_Board'), $tree);

        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Category','Forum_Board'));
        $this->assertEquals(array('Forum_Category', 'Forum_Board'), $tree);
    }
    public function testBuildFlushTree3(): void
    {

        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Entry','Forum_Board'));
        $this->assertEquals(array('Forum_Entry','Forum_Board'), $tree);

        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Board','Forum_Entry'));
        $this->assertEquals(array('Forum_Board','Forum_Entry'), $tree);
    }
    public function testBuildFlushTree4(): void
    {
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Thread','Forum_Board'));
        $this->assertEquals(array('Forum_Board', 'Forum_Thread'), $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Board','Forum_Thread'));
        $this->assertEquals(array('Forum_Board','Forum_Thread'), $tree);
    }
    public function testBuildFlushTree5(): void
    {
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Board','Forum_Thread','Forum_Entry'));
        $this->assertEquals(array('Forum_Board','Forum_Thread','Forum_Entry'), $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Board','Forum_Entry','Forum_Thread'));
        $this->assertEquals(array('Forum_Board','Forum_Thread','Forum_Entry'), $tree);
    }
    public function testBuildFlushTree6(): void
    {
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Entry','Forum_Board','Forum_Thread'));
        $this->assertEquals(array('Forum_Board','Forum_Thread','Forum_Entry'), $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Entry','Forum_Thread','Forum_Board'));
        $this->assertEquals(array('Forum_Board','Forum_Thread','Forum_Entry'), $tree);
    }
    public function testBuildFlushTree7(): void
    {
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Thread','Forum_Board','Forum_Entry'));
        $this->assertEquals(array('Forum_Board','Forum_Thread','Forum_Entry'), $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Thread','Forum_Entry','Forum_Board'));
        $this->assertEquals(array('Forum_Board','Forum_Thread','Forum_Entry'), $tree);
    }
    public function testBuildFlushTree8(): void
    {
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Board','Forum_Thread','Forum_Category'));
        $this->assertEquals(array('Forum_Category','Forum_Board','Forum_Thread'), $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Category','Forum_Thread','Forum_Board'));
        $this->assertEquals(array('Forum_Category','Forum_Board','Forum_Thread'), $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Thread','Forum_Board','Forum_Category'));
        $this->assertEquals(array('Forum_Category','Forum_Board','Forum_Thread'), $tree);
    }
    public function testBuildFlushTree9(): void
    {
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Board','Forum_Thread','Forum_Category','Forum_Entry'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Board','Forum_Thread','Forum_Entry','Forum_Category'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Board','Forum_Category','Forum_Thread','Forum_Entry'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
    }
    public function testBuildFlushTree10(): void
    {
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Entry','Forum_Thread','Forum_Board','Forum_Category'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Entry','Forum_Thread','Forum_Category','Forum_Board'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Entry','Forum_Category','Forum_Board','Forum_Thread'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
    }
    public function testBuildFlushTree11(): void
    {
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Thread','Forum_Category','Forum_Board','Forum_Entry'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Thread','Forum_Entry','Forum_Category','Forum_Board'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Thread','Forum_Board','Forum_Entry','Forum_Category'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
    }
    public function testBuildFlushTree12(): void
    {
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Category','Forum_Entry','Forum_Board','Forum_Thread'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Category','Forum_Thread','Forum_Entry','Forum_Board'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
        $tree = $this->unitOfWork->buildFlushTree(array('Forum_Category','Forum_Board','Forum_Thread','Forum_Entry'));
        $this->assertEquals(self::FORUM_ORDER, $tree);
    }
}
