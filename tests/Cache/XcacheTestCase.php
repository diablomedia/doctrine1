<?php

/*
 *  $Id: XcacheTestCase.php 7490 2010-03-29 19:53:27Z jwage $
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
 * Doctrine_Cache_XcacheTestCase
 *
 * @package     Doctrine
 * @subpackage  Doctrine_Cache
 * @author      David Abdemoulaie <dave@hobodave.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.2
 * @version     $Revision: 7490 $
 */
#[\PHPUnit\Framework\Attributes\Group('cache')]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class Doctrine_Cache_XcacheTestCase extends Doctrine_Cache_AbstractTestCase
{
    public function testExtensionRequirement(): void
    {
        if (!extension_loaded('xcache')) {
            $this->expectException(Doctrine_Cache_Exception::class);
        }
        $this->assertInstanceOf(Doctrine_Cache_Driver::class, new Doctrine_Cache_Xcache());
    }

    protected function _clearCache(): void
    {
        if (!extension_loaded('xcache')) {
            require_once __DIR__ . '/fixtures/xcache.php';
        }
        for ($i = 0, $count = xcache_count(XC_TYPE_VAR); $i < $count; $i++) {
            xcache_clear_cache(XC_TYPE_VAR, $i);
        }
    }

    protected function _getCacheDriver(): Doctrine_Cache_Driver
    {
        if (extension_loaded('xcache')) {
            return new Doctrine_Cache_Xcache();
        }

        // Only the constructor checks for the extension. Exercise the real driver
        // against the process-local substitute for the extension's functions.
        return new class extends Doctrine_Cache_Xcache {
            public function __construct()
            {
                Doctrine_Cache_Driver::__construct();
            }
        };
    }
}
