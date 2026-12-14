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
 * Doctrine_Ticket_DC57TestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_DC57TestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Ticket_DC57_Article');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
    }

    public function testMidnightAndDateOnlyRepresentTheSameTimestamp(): void
    {
        $test            = new Ticket_DC57_Article();
        $test->date      = '1985-09-01';
        $test->timestamp = '1985-09-01 00:00:00';
        $test->save();
        $test->refresh();

        $test->date      = '1985-09-01';
        $test->timestamp = '1985-09-01';
        $this->assertFalse($test->isModified());
    }

    public function testOldDates(): void
    {
        $test            = new Ticket_DC57_Article();
        $test->timestamp = '1776-07-04';
        $test->save();
        $test->refresh();

        $this->assertSame('1776-07-04', substr($test->timestamp, 0, 10));
        $test->timestamp = '1492-09-01';
        $this->assertTrue($test->isModified());
        $test->save();
        $test->refresh();
        $this->assertSame('1492-09-01', substr($test->timestamp, 0, 10));
    }
}

/**
 * @property string|null $date
 * @property string|null $timestamp
 */
class Ticket_DC57_Article extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('title', 'string', 255);
        $this->hasColumn('date', 'date');
        $this->hasColumn('timestamp', 'timestamp');
    }
}
