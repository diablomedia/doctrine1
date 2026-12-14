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
 * Doctrine_Query_ConditionTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('query')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Query_ConditionTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
    }

    /** @todo belongs in TokenizerTestCase? */
    public function testBracktExplode(): void
    {
        $tokenizer = new Doctrine_Query_Tokenizer();
        $str       = 'item OR item OR item';
        $parts     = $tokenizer->bracketExplode($str, array(' OR '), '(', ')');

        $this->assertEquals(array('item','item','item'), $parts);
    }
    public function testConditionParser(): void
    {
        $query = new Doctrine_Query($this->connection);

        $query->select('User.id')->from('User')->where("User.name LIKE 'z%' OR User.name LIKE 's%'");

        $sql = "SELECT e.id AS e__id FROM entity e WHERE (e.name LIKE 'z%' OR e.name LIKE 's%') AND (e.type = 0)";
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("(User.name LIKE 'z%') OR (User.name LIKE 's%')");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("((User.name LIKE 'z%') OR (User.name LIKE 's%'))");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("(((User.name LIKE 'z%') OR (User.name LIKE 's%')))");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("(((User.name LIKE 'z%') OR User.name LIKE 's%'))");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("(User.name LIKE 'z%') OR User.name LIKE 's%' AND User.name LIKE 'a%'");

        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE (e.name LIKE 'z%' OR (e.name LIKE 's%' AND e.name LIKE 'a%')) AND (e.type = 0)", $query->getSqlQuery());

        $query->where("(((User.name LIKE 'z%') OR User.name LIKE 's%')) AND User.name LIKE 'a%'");
        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE ((e.name LIKE 'z%' OR e.name LIKE 's%') AND e.name LIKE 'a%') AND (e.type = 0)", $query->getSqlQuery());

        $query->where("((((User.name LIKE 'z%') OR User.name LIKE 's%')) AND User.name LIKE 'a%')");
        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE ((e.name LIKE 'z%' OR e.name LIKE 's%') AND e.name LIKE 'a%') AND (e.type = 0)", $query->getSqlQuery());

        $query->where("(((((User.name LIKE 'z%') OR User.name LIKE 's%')) AND User.name LIKE 'a%'))");
        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE ((e.name LIKE 'z%' OR e.name LIKE 's%') AND e.name LIKE 'a%') AND (e.type = 0)", $query->getSqlQuery());
    }

    public function testConditionParser2(): void
    {
        $query = new Doctrine_Query($this->connection);

        $query->select('User.id')->from('User')->where("User.name LIKE 'z%' OR User.name LIKE 's%'");

        $sql = "SELECT e.id AS e__id FROM entity e WHERE (e.name LIKE 'z%' OR e.name LIKE 's%') AND (e.type = 0)";
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("(User.name LIKE 'z%') OR (User.name LIKE 's%')");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("((User.name LIKE 'z%') OR (User.name LIKE 's%'))");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("(((User.name LIKE 'z%') OR (User.name LIKE 's%')))");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("(((User.name LIKE 'z%') OR User.name LIKE 's%'))");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("(User.name LIKE 'z%') OR User.name LIKE 's%' AND User.name LIKE 'a%'");

        $sql = "SELECT e.id AS e__id FROM entity e WHERE ((e.name LIKE 'z%' OR e.name LIKE 's%') AND e.name LIKE 'a%') AND (e.type = 0)";

        $this->assertEquals("SELECT e.id AS e__id FROM entity e WHERE (e.name LIKE 'z%' OR (e.name LIKE 's%' AND e.name LIKE 'a%')) AND (e.type = 0)", $query->getSqlQuery());

        $query->where("(((User.name LIKE 'z%') OR User.name LIKE 's%')) AND User.name LIKE 'a%'");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("((((User.name LIKE 'z%') OR User.name LIKE 's%')) AND User.name LIKE 'a%')");
        $this->assertEquals($sql, $query->getSqlQuery());

        $query->where("(((((User.name LIKE 'z%') OR User.name LIKE 's%')) AND User.name LIKE 'a%'))");
        $this->assertEquals($sql, $query->getSqlQuery());
    }
}
