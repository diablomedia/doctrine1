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
 * Doctrine_Hydrate_Scalar_TestCase
 *
 * @package     Doctrine
 * @author      Roman Borschel <roman@code-factory.org>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.1
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Hydrate_PerformanceTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
        // Generate 10,000 rows in one statement on both SQLite and MySQL.
        $digits = '(SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4'
            . ' UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9)';
        $this->conn->exec("INSERT INTO hydrate_performance (column1, column2, column3, column4, column5, column6)
            SELECT 'a', 'b', 'c', 'd', 'e', 'f' FROM $digits a CROSS JOIN $digits b CROSS JOIN $digits c CROSS JOIN $digits d");
    }

    public function prepareTables(): void
    {
        $this->tables = array('HydratePerformance');
        parent::prepareTables();
    }

    public function testPerformance(): void
    {
        $records = Doctrine_Core::getTable('HydratePerformance')->createQuery('u')->execute();
        $this->assertCount(10000, $records);
        $this->assertSame('a', $records[0]->column1);
        $this->assertSame('f', $records[9999]->column6);
    }
}

class HydratePerformance extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('column1', 'string', 255);
        $this->hasColumn('column2', 'string', 255);
        $this->hasColumn('column3', 'string', 255);
        $this->hasColumn('column4', 'string', 255);
        $this->hasColumn('column5', 'string', 255);
        $this->hasColumn('column6', 'string', 255);
    }
}
