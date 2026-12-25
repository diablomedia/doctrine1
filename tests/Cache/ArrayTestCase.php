<?php

/*
 *  $Id: ArrayTestCase.php 7490 2010-03-29 19:53:27Z jwage $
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
 * Doctrine_Cache_ArrayTestCase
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
class Doctrine_Cache_ArrayTestCase extends Doctrine_Cache_AbstractTestCase
{
    public function testFetchDistinguishesZeroFromACacheMiss(): void
    {
        $cache = new Doctrine_Cache_Array();
        $cache->save('count', '0');
        self::assertSame('0', $cache->fetch('count'));
        self::assertFalse($cache->fetch('missing'));
    }

    protected function _clearCache(): void
    {
        // do nothing
    }

    protected function _getCacheDriver(): Doctrine_Cache_Driver
    {
        return new Doctrine_Cache_Array();
    }
}
