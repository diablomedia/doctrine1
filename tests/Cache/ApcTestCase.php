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
 * Doctrine_Cache_ApcTestCase
 *
 * @package     Doctrine
 * @subpackage  Doctrine_Cache
 * @author      David Abdemoulaie <dave@hobodave.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.2
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('cache')]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class Doctrine_Cache_ApcTestCase extends Doctrine_Cache_AbstractTestCase
{
    public function testExtensionRequirement(): void
    {
        if (!extension_loaded('apc')) {
            $this->expectException(Doctrine_Cache_Exception::class);
        }
        $this->assertInstanceOf(Doctrine_Cache_Driver::class, new Doctrine_Cache_Apc());
    }

    protected function _clearCache(): void
    {
        if (!extension_loaded('apc')) {
            require_once __DIR__ . '/fixtures/apc.php';
        }
        apc_clear_cache('user');
    }

    protected function _getCacheDriver(): Doctrine_Cache_Driver
    {
        if (extension_loaded('apc')) {
            return new Doctrine_Cache_Apc();
        }

        // Only the constructor checks for the extension. Exercise the real driver
        // against the process-local substitute for the extension's functions.
        return new class extends Doctrine_Cache_Apc {
            public function __construct()
            {
                Doctrine_Cache_Driver::__construct();
            }
        };
    }
}
