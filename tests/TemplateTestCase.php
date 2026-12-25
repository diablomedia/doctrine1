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
 * Doctrine_TemplateTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('unsorted')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_TemplateTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void {}
    public function prepareData(): void {}

    public function testTemplateOptionsUseTheDefaultForMissingAndNullValues(): void
    {
        $template = new UserTemplate(['enabled' => false, 'limit' => null]);
        self::assertFalse($template->getOption('enabled', true));
        self::assertSame(10, $template->getOption('limit', 10));
        self::assertSame('name', $template->getOption('sort', 'name'));
    }

    private function registerImplementations(): void
    {
        $this->manager->setImpl('UserTemplate', 'ConcreteUser')
                      ->setImpl('GroupUserTemplate', 'ConcreteGroupUser')
                      ->setImpl('GroupTemplate', 'ConcreteGroup')
                      ->setImpl('EmailTemplate', 'ConcreteEmail');
    }

    public function testPlainTemplateHasNoPlugin(): void
    {
        self::assertFalse((new UserTemplate())->hasPlugin());
    }

    public function testAccessingNonExistingImplementationThrowsException(): void
    {
        $this->expectException(Doctrine_Relation_Parser_Exception::class);
        $user = new ConcreteUser();
        $user->Group;
    }

    public function testAccessingExistingImplementationSupportsAssociations(): void
    {
        $this->registerImplementations();

        $user  = new ConcreteUser();
        $group = $user->Group[0];

        $this->assertInstanceOf(ConcreteGroup::class, $group);

        $this->assertInstanceOf(ConcreteUser::class, $group->User[0]);
    }
    public function testAccessingExistingImplementationSupportsForeignKeyRelations(): void
    {
        $this->registerImplementations();
        $user = new ConcreteUser();

        $this->assertInstanceOf(ConcreteEmail::class, $user->Email[0]);
    }

    public function testShouldCallMethodInTemplate(): void
    {
        $user = new ConcreteUser();
        $this->assertEquals('foo', $user->foo());
    }
}

// move these to ../templates?
